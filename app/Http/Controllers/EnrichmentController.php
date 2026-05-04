<?php

namespace App\Http\Controllers;

use App\Models\EnrichmentRequest;
use App\Services\CompanyLookupService;
use App\Services\CompanyNameNormalizer;
use App\Services\ConfidenceScorer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class EnrichmentController extends Controller
{
    public function index(): View
    {
        return view('enrichment.index');
    }

    public function store(
        Request $request,
        CompanyNameNormalizer $normalizer,
        CompanyLookupService $lookup,
        ConfidenceScorer $scorer,
    ): RedirectResponse {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'mailing_address' => ['required', 'string', 'max:500'],
        ]);

        try {
            $normalized = $normalizer->normalize($validated['company_name']);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['company_name' => $exception->getMessage()])->withInput();
        }

        $enrichmentRequest = EnrichmentRequest::create([
            'input_company_name' => $normalized['company_name'],
            'input_mailing_address' => $validated['mailing_address'],
            'normalized_query' => $normalized['normalized_query'],
            'status' => 'processing',
        ]);

        $lookupResult = $lookup->search($normalized['company_name'], $validated['mailing_address']);

        $confidenceScore = count($lookupResult['company_matches']) > 0
            ? max(array_column($lookupResult['company_matches'], 'confidence_score'))
            : $scorer->score([
            'company_matches' => $lookupResult['company_matches'],
            'source_links' => $lookupResult['source_links'],
            'sec_match_found' => $lookupResult['sec_match_found'],
            'registry_match_found' => $lookupResult['registry_match_found'],
            'knowledge_graph_match_found' => $lookupResult['knowledge_graph_match_found'],
            'open_source_match_found' => $lookupResult['open_source_match_found'],
            'domain_match_found' => $lookupResult['domain_match_found'],
        ]);

        $enrichmentRequest->result()->create([
            'company_name' => $normalized['company_name'],
            'company_matches' => $lookupResult['company_matches'],
            'source_links' => $lookupResult['source_links'],
            'source_status' => $lookupResult['source_status'],
            'confidence_score' => $confidenceScore,
        ]);

        $enrichmentRequest->update([
            'status' => count($lookupResult['company_matches']) > 0 ? 'completed' : 'failed',
            'error_message' => count($lookupResult['company_matches']) > 0
                ? null
                : 'No exact public-source matches were found. Try a more specific company name.',
        ]);

        return redirect()->route('enrichments.show', $enrichmentRequest);
    }

    public function show(EnrichmentRequest $enrichmentRequest): View
    {
        $enrichmentRequest->load('result');

        return view('enrichment.show', [
            'enrichmentRequest' => $enrichmentRequest,
            'result' => $enrichmentRequest->result,
        ]);
    }
}
