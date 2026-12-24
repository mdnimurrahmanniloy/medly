<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Services\AuditLogger;
use App\Services\HealthSummaryBuilder;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ExportController extends Controller
{
    public function create()
    {
        return view('exports.create', [
            'members' => FamilyMember::where('user_id', auth()->id())->orderBy('name')->get(),
            'sections' => HealthSummaryBuilder::SECTIONS,
        ]);
    }

    // Builds the PDF and sends it as a download.
    public function generate(Request $request)
    {
        $data = $request->validate([
            'family_member_id' => ['required', 'integer'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*' => [Rule::in(array_keys(HealthSummaryBuilder::SECTIONS))],
        ]);

        $member = FamilyMember::findOrFail($data['family_member_id']);
        abort_unless($member->isAccessibleBy(auth()->user()), 403);

        $summary = HealthSummaryBuilder::build($member, Carbon::parse($data['from']), Carbon::parse($data['to']), $data['sections']);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('exports.summary', $summary)->render());
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        AuditLogger::record(
            'summary.exported',
            $member->id,
            $summary['from']->format('d M Y') . ' to ' . $summary['to']->format('d M Y')
        );

        $filename = Str::slug($member->name) . '-health-summary-' . now()->format('Y-m-d') . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
