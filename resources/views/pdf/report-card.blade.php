<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Raport Siswa</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background-color: #f3f4f6; }
    </style>
</head>
<body>
    <h1>{{ $school->name }}</h1>
    <p>Laporan Hasil Belajar — {{ $card->term->year_name }} (Semester {{ $card->term->semester }})</p>
    <p><strong>Siswa:</strong> {{ $card->student->user->name }} (NIS: {{ $card->student->nis ?? '-' }}) · <strong>Kelas:</strong> {{ $card->classroom->name }}</p>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Mata Pelajaran</th>
                <th>Nilai Akhir</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($card->subject_grades as $row)
                <tr>
                    <td>{{ $row['subject_code'] }}</td>
                    <td>{{ $row['subject_name'] }}</td>
                    <td>{{ $row['final_score'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top: 12px;"><strong>Rata-rata Akhir:</strong> {{ $card->final_average }}</p>
    <p><strong>Kehadiran:</strong> Hadir {{ $card->attendance_summary['present'] ?? 0 }}, Sakit {{ $card->attendance_summary['sick'] ?? 0 }}, Izin {{ $card->attendance_summary['permitted'] ?? 0 }}, Alpa {{ $card->attendance_summary['absent'] ?? 0 }}, Terlambat {{ $card->attendance_summary['late'] ?? 0 }}</p>
    @if ($card->teacher_note)
        <p><strong>Catatan Guru:</strong> {{ $card->teacher_note }}</p>
    @endif
</body>
</html>
