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
    <h1><?php echo e($school->name); ?></h1>
    <p>Laporan Hasil Belajar — <?php echo e($card->term->year_name); ?> (Semester <?php echo e($card->term->semester); ?>)</p>
    <p><strong>Siswa:</strong> <?php echo e($card->student->user->name); ?> (NIS: <?php echo e($card->student->nis ?? '-'); ?>) · <strong>Kelas:</strong> <?php echo e($card->classroom->name); ?></p>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Mata Pelajaran</th>
                <th>Nilai Akhir</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $card->subject_grades; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($row['subject_code']); ?></td>
                    <td><?php echo e($row['subject_name']); ?></td>
                    <td><?php echo e($row['final_score'] ?? '-'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>

    <p style="margin-top: 12px;"><strong>Rata-rata Akhir:</strong> <?php echo e($card->final_average); ?></p>
    <p><strong>Kehadiran:</strong> Hadir <?php echo e($card->attendance_summary['present'] ?? 0); ?>, Sakit <?php echo e($card->attendance_summary['sick'] ?? 0); ?>, Izin <?php echo e($card->attendance_summary['permitted'] ?? 0); ?>, Alpa <?php echo e($card->attendance_summary['absent'] ?? 0); ?>, Terlambat <?php echo e($card->attendance_summary['late'] ?? 0); ?></p>
    <?php if($card->teacher_note): ?>
        <p><strong>Catatan Guru:</strong> <?php echo e($card->teacher_note); ?></p>
    <?php endif; ?>
</body>
</html>
<?php /**PATH C:\Users\INIXINDO\Documents\vicky\sekolah\resources\views/pdf/report-card.blade.php ENDPATH**/ ?>