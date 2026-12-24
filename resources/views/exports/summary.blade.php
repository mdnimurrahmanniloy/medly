<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Health summary</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1e293b; margin: 0; }
        h1 { font-size: 20px; margin: 0 0 2px 0; color: #3B5B78; }
        h2 { font-size: 13px; margin: 18px 0 6px 0; padding-bottom: 3px; border-bottom: 2px solid #3B5B78; color: #0f172a; }
        .muted { color: #64748b; }
        .box { border: 1px solid #cbd5e1; padding: 8px 10px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: #f1f5f9; font-size: 9px; text-transform: uppercase; color: #475569; padding: 5px 6px; border: 1px solid #cbd5e1; }
        td { padding: 5px 6px; border: 1px solid #e2e8f0; vertical-align: top; }
        .tag { padding: 1px 5px; border: 1px solid #cbd5e1; }
        .high { color: #b91c1c; font-weight: bold; }
        .low { color: #0369a1; font-weight: bold; }
        .footer { margin-top: 24px; padding-top: 6px; border-top: 1px solid #cbd5e1; font-size: 8px; color: #64748b; }
    </style>
</head>
<body>
    <h1>Health summary</h1>
    <p class="muted" style="margin: 0 0 10px 0;">
        Period: {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}
        &nbsp;|&nbsp; Created {{ $generatedAt->format('d M Y, H:i') }} with Medly
    </p>

    <div class="box">
        <strong style="font-size: 13px;">{{ $member->name }}</strong><br>
        {{ $member->relationship }}, born {{ $member->date_of_birth->format('d M Y') }} ({{ $member->ageText() }})
    </div>

    @if (in_array('profile', $sections, true))
        <h2>Details, allergies and conditions</h2>
        @php($profile = $member->healthProfile)
        <table>
            <tr>
                <th style="width: 25%;">Blood group</th>
                <td>{{ $profile && $profile->blood_group ? $profile->blood_group : 'Not recorded' }}</td>
            </tr>
            <tr>
                <th>Emergency contact</th>
                <td>
                    @if ($profile && $profile->emergency_contact_name)
                        {{ $profile->emergency_contact_name }} {{ $profile->emergency_contact_phone ? '(' . $profile->emergency_contact_phone . ')' : '' }}
                    @else
                        Not recorded
                    @endif
                </td>
            </tr>
            <tr>
                <th>Allergies</th>
                <td>{{ $member->allergies->isEmpty() ? 'None recorded' : $member->allergies->pluck('name')->join(', ') }}</td>
            </tr>
            <tr>
                <th>Conditions</th>
                <td>{{ $member->conditions->isEmpty() ? 'None recorded' : $member->conditions->pluck('name')->join(', ') }}</td>
            </tr>
        </table>
    @endif

    @if (in_array('medicines', $sections, true))
        <h2>Medicines</h2>
        @if ($medicines->isEmpty())
            <p class="muted">No medicines in this period.</p>
        @else
            <table>
                <tr><th>Medicine</th><th>Dose</th><th>Started</th><th>Ended</th><th>Prescribed by</th></tr>
                @foreach ($medicines as $medicine)
                    <tr>
                        <td>{{ $medicine->name }}</td>
                        <td>{{ $medicine->dose ?? '-' }}</td>
                        <td>{{ $medicine->start_date->format('d M Y') }}</td>
                        <td>
                            @if ($medicine->stopped_at)
                                Stopped {{ $medicine->stopped_at->format('d M Y') }}
                            @elseif ($medicine->end_date)
                                {{ $medicine->end_date->format('d M Y') }}
                            @else
                                Ongoing
                            @endif
                        </td>
                        <td>{{ $medicine->prescriber ?? '-' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (in_array('vaccinations', $sections, true))
        <h2>Vaccinations</h2>
        @if ($vaccinations->isEmpty())
            <p class="muted">No vaccinations recorded in this period.</p>
        @else
            <table>
                <tr><th>Date given</th><th>Vaccine</th><th>Notes</th></tr>
                @foreach ($vaccinations as $record)
                    <tr>
                        <td>{{ $record->date_given->format('d M Y') }}</td>
                        <td>{{ $record->vaccine->name }}</td>
                        <td>{{ $record->notes ?? '-' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (in_array('visits', $sections, true))
        <h2>Doctor visits</h2>
        @if ($visits->isEmpty())
            <p class="muted">No visits in this period.</p>
        @else
            <table>
                <tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th>Notes</th></tr>
                @foreach ($visits as $visit)
                    <tr>
                        <td>{{ $visit->visit_date->format('d M Y') }}</td>
                        <td>{{ $visit->doctor_name }}</td>
                        <td>{{ $visit->diagnosis ?? '-' }}</td>
                        <td>{{ $visit->notes ?? '-' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (in_array('tests', $sections, true))
        <h2>Test reports</h2>
        @if ($tests->isEmpty())
            <p class="muted">No tests in this period.</p>
        @else
            <table>
                <tr><th>Test</th><th>Ordered</th><th>Report expected</th><th>Status</th></tr>
                @foreach ($tests as $test)
                    <tr>
                        <td>{{ $test->test_name }}</td>
                        <td>{{ $test->ordered_date->format('d M Y') }}</td>
                        <td>{{ $test->expected_date->format('d M Y') }}</td>
                        <td>{{ ucfirst($test->displayStatus()) }}{{ $test->received_at ? ' on ' . $test->received_at->format('d M Y') : '' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (in_array('documents', $sections, true))
        <h2>Documents list</h2>
        @if ($documents->isEmpty())
            <p class="muted">No documents in this period.</p>
        @else
            <table>
                <tr><th>Date</th><th>Title</th><th>Type</th></tr>
                @foreach ($documents as $document)
                    <tr>
                        <td>{{ $document->document_date->format('d M Y') }}</td>
                        <td>{{ $document->title }}</td>
                        <td>{{ $document->type }}</td>
                    </tr>
                @endforeach
            </table>
            <p class="muted">Only the list is included here. The files themselves are not attached.</p>
        @endif
    @endif

    @if (in_array('readings', $sections, true))
        <h2>Health readings</h2>
        @if ($readings->isEmpty())
            <p class="muted">No readings in this period.</p>
        @else
            <table>
                <tr><th>When</th><th>Reading</th><th>Value</th><th>Normal range</th><th>Status</th></tr>
                @foreach ($readings as $reading)
                    <tr>
                        <td>{{ $reading->measured_at->format('d M Y, H:i') }}</td>
                        <td>{{ $reading->referenceRange->type }}</td>
                        <td>{{ $reading->value }} {{ $reading->referenceRange->unit }}</td>
                        <td>{{ $reading->referenceRange->rangeText() }}</td>
                        <td class="{{ $reading->status === 'high' ? 'high' : ($reading->status === 'low' ? 'low' : '') }}">{{ ucfirst($reading->status) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endif

    @if (in_array('appointments', $sections, true))
        <h2>Appointments</h2>
        @if ($appointments->isEmpty())
            <p class="muted">No appointments in this period.</p>
        @else
            <table>
                <tr><th>When</th><th>Title</th><th>Location</th></tr>
                @foreach ($appointments as $appointment)
                    <tr>
                        <td>{{ $appointment->appointment_at->format('d M Y, H:i') }}</td>
                        <td>{{ $appointment->title }}</td>
                        <td>{{ $appointment->location ?? '-' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endif

    <p class="footer">
        Created with Medly from information recorded by the family. This summary is for awareness and does not replace a doctor's records.
    </p>
</body>
</html>
