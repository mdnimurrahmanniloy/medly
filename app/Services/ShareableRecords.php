<?php

namespace App\Services;

use App\Models\FamilyMember;
use App\Models\MedicalDocument;
use App\Models\Measurement;
use App\Models\Medication;
use App\Models\ShareSession;
use App\Models\TestRequest;
use App\Models\Visit;

// Knows which kinds of record can be shared, which ones belong to a person,
// and which ones a sharing session really contains.
class ShareableRecords
{
    // type => [title on the page, model class]
    public const TYPES = [
        'document' => ['Documents', MedicalDocument::class],
        'visit' => ['Doctor visits', Visit::class],
        'medication' => ['Medicines', Medication::class],
        'measurement' => ['Health readings', Measurement::class],
        'test' => ['Test reports', TestRequest::class],
    ];

    // Everything the owner could pick for this person.
    public static function available(FamilyMember $member): array
    {
        $id = $member->id;

        return [
            'document' => MedicalDocument::where('family_member_id', $id)->orderByDesc('document_date')->get(),
            'visit' => Visit::where('family_member_id', $id)->orderByDesc('visit_date')->get(),
            'medication' => Medication::where('family_member_id', $id)->orderBy('name')->get(),
            'measurement' => Measurement::where('family_member_id', $id)->with('referenceRange')->orderByDesc('measured_at')->limit(60)->get(),
            'test' => TestRequest::where('family_member_id', $id)->orderByDesc('ordered_date')->get(),
        ];
    }

    // Keeps only the ids that really belong to this person, so nobody
    // can share somebody else's record by changing a number in the form.
    public static function validIds(FamilyMember $member, string $type, array $ids): array
    {
        $class = self::TYPES[$type][1];
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($ids === []) {
            return [];
        }

        return $class::where('family_member_id', $member->id)->whereIn('id', $ids)->pluck('id')->all();
    }

    // Exactly what a doctor may see: the records saved in the session.
    public static function forSession(ShareSession $session): array
    {
        $result = [];

        foreach (self::TYPES as $type => [$label, $class]) {
            $ids = $session->records()->where('record_type', $type)->pluck('record_id');

            $query = $class::where('family_member_id', $session->family_member_id)->whereIn('id', $ids);

            $result[$type] = match ($type) {
                'document' => $query->orderByDesc('document_date')->get(),
                'visit' => $query->orderByDesc('visit_date')->get(),
                'medication' => $query->orderBy('name')->get(),
                'measurement' => $query->with('referenceRange')->orderByDesc('measured_at')->get(),
                'test' => $query->orderByDesc('ordered_date')->get(),
            };
        }

        return $result;
    }
}
