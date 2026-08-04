<?php

namespace App\Http\Controllers;

use App\CampaignAssessment;
use App\CampaignAssessmentNote;
use App\CampaignAssessmentNoteEvidenceFile;
use App\Entities\Assessment;
use App\Entities\Campaign;
use App\Entities\EvidenceEntry;
use App\Entities\EvidenceEntryFile;
use App\Helpers\API\Client as ApiClient;
use App\Http\Resources\CampaignAssessmentNoteResource;
use App\Http\Resources\EvidenceEntryResource;
use Illuminate\Http\Request;

class CampaignAssessmentNoteController extends Controller
{

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $campaignAssessmentNotes = CampaignAssessmentNote::whereHas('campaignAssessment', function ($query) use ($request) {
            $query->where('campaign_id', $request->campaign_id);
            $query->where('assessment_id', $request->assessment_id);
            $query->where('entity_id', $request->entity_id);
        })
            ->paginate(15);

        $campaignAssessmentNotes = CampaignAssessmentNoteResource::collection($campaignAssessmentNotes)->response()->getData(true);

        return ApiClient::respondSuccess(
            'Campaign Assessment Notes listed successfully',
            [
                'Campaign Assessment Notes' => $campaignAssessmentNotes
            ]
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $campaignAssessment = CampaignAssessment::updateOrCreate([
            'campaign_id' => $request->campaign_id,
            'assessment_id' => $request->assessment_id,
            'entity_id' => $request->entity_id,
        ]);

        $request->merge(['campaign_assessment_id' => $campaignAssessment->id]);

        $data = $request->except(['campaign_id', 'assessment_id', 'entity_id','supported_documents']);
        $campaignAssessmentNote = CampaignAssessmentNote::updateOrCreate($data);
        
        if ($request->has('supported_documents') && is_array($request->supported_documents)) {
            $campaignAssessmentNote->evidenceFiles()->sync(
                $request->supported_documents
            );
        }
        
        return ApiClient::respondSuccess('Campaign assessment note created successfully', compact('campaignAssessmentNote'));
    }

    /**
     * Display the specified resource.
     */
    public function show(CampaignAssessmentNote $campaignAssessmentNote)
    {
        $campaignAssessmentNote = CampaignAssessmentNote::find($campaignAssessmentNote);
        return ApiClient::respondSuccess('Campaign assessment note retrieved successfully', compact('campaignAssessmentNote'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CampaignAssessmentNote $campaignAssessmentNote)
    {
        $campaignAssessmentNote->update($request->all());

        if ($request->has('supported_documents') && is_array($request->supported_documents)) {
            $campaignAssessmentNote->evidenceFiles()->sync(
                $request->supported_documents
            );
        }
        
        return ApiClient::respondSuccess(
            'Campaign assessment note updated successfully',
            compact('campaignAssessmentNote')
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        CampaignAssessmentNote::destroy($id);
        return ApiClient::respondSuccess('Campaign assessment note deleted successfully');
    }

    public function campaignEntityFiles(Request $request)
    {
        $files_list =  EvidenceEntryFile::whereHas('evidenceEntry', function ($q) use ($request) {
            $q->whereCampaignId($request->campaign_id)->whereEntityId($request->entity_id);
        })->get();


        $data= EvidenceEntryResource::collection($files_list);
        return ApiClient::respondSuccess('Campaign assessment note deleted successfully',$data);

    }
}
