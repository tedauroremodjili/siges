<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></head><body>
<?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php ($snap = $card->snapshot); ?>
    <?php echo $__env->make('pdf._header', ['title' => __('Report card'), 'school' => $school], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <table class="noborder" style="margin-bottom:6px">
        <tr><td><strong><?php echo e(__('Student')); ?>:</strong> <?php echo e($card->student->full_name); ?></td><td><strong><?php echo e(__('Matricule')); ?>:</strong> <?php echo e($card->student->matricule); ?></td><td><strong><?php echo e(__('Class')); ?>:</strong> <?php echo e($card->schoolClass->name); ?></td></tr>
        <tr><td><strong><?php echo e(__('Academic year')); ?>:</strong> <?php echo e($card->academicYear->name); ?></td><td><strong><?php echo e(__('Period')); ?>:</strong> <?php echo e($card->period?->name ?? __('Annual')); ?></td><td><strong><?php echo e(__('Born on')); ?>:</strong> <?php echo e($card->student->birth_date?->format('d/m/Y')); ?></td></tr>
    </table>
    <table>
        <tr><th><?php echo e(__('Subject')); ?></th><th><?php echo e(__('Teacher')); ?></th>
            <?php ($cats = collect($card->details)->flatMap(fn ($d) => array_keys($d->category_averages ?? []))->unique()->values()); ?>
            <?php $__currentLoopData = $cats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th><?php echo e($c); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <th><?php echo e(__('Average')); ?></th><th><?php echo e(__('Coef.')); ?></th><th><?php echo e(__('Points')); ?></th><th><?php echo e(__('Rank')); ?></th><th><?php echo e(__('Appreciation')); ?></th></tr>
        <?php $__currentLoopData = $card->details; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr><td><?php echo e($d->subject_name); ?></td><td class="muted"><?php echo e($d->teacher_name); ?></td>
                <?php $__currentLoopData = $cats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><td class="center"><?php echo e(avg_fmt($d->category_averages[$c] ?? null)); ?></td><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <td class="center"><strong><?php echo e(avg_fmt($d->average)); ?></strong></td><td class="center"><?php echo e($d->coefficient + 0); ?></td><td class="center"><?php echo e(avg_fmt($d->weighted_points)); ?></td>
                <td class="center"><?php echo e($d->rank); ?></td><td><?php echo e($d->appreciation && \Illuminate\Support\Facades\Lang::has('enums.appreciation.'.$d->appreciation) ? __('enums.appreciation.'.$d->appreciation) : $d->appreciation); ?></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <tr><th colspan="<?php echo e(2 + $cats->count()); ?>" class="right"><?php echo e(__('Totals')); ?></th><th></th><th><?php echo e($snap['coefficients'] ?? ''); ?></th><th><?php echo e(avg_fmt($snap['points'] ?? null)); ?></th><th colspan="2"></th></tr>
    </table>
    <table style="margin-top:8px">
        <tr><td><strong><?php echo e(__('General average')); ?>:</strong> <?php echo e(avg_fmt($card->general_average)); ?> / <?php echo e($snap['scale'] ?? ''); ?></td>
            <td><strong><?php echo e(__('Rank')); ?>:</strong> <?php echo e($card->rank ?? '—'); ?> / <?php echo e($card->class_size); ?></td>
            <td><strong><?php echo e(__('Class average')); ?>:</strong> <?php echo e(avg_fmt($card->class_average)); ?></td>
            <td><strong><?php echo e(__('Best / lowest')); ?>:</strong> <?php echo e(avg_fmt($card->best_average)); ?> / <?php echo e(avg_fmt($card->lowest_average)); ?></td></tr>
        <tr><td colspan="2"><strong><?php echo e(__('Appreciation')); ?>:</strong> <?php echo e($card->appreciation && \Illuminate\Support\Facades\Lang::has('enums.appreciation.'.$card->appreciation) ? __('enums.appreciation.'.$card->appreciation) : $card->appreciation); ?></td>
            <td colspan="2"><strong><?php echo e(__('Decision')); ?>:</strong> <?php echo e($card->decision ? (\Illuminate\Support\Facades\Lang::has('enums.decision.'.$card->decision) ? __('enums.decision.'.$card->decision) : $card->decision) : ''); ?></td></tr>
    </table>
    <?php if(!empty($snap['units'])): ?>
    <table style="margin-top:8px">
        <tr><th><?php echo e(__('Teaching unit')); ?></th><th><?php echo e(__('ECTS credits')); ?></th><th><?php echo e(__('Average')); ?></th><th><?php echo e(__('Result')); ?></th><th><?php echo e(__('Credits earned')); ?></th></tr>
        <?php $__currentLoopData = $snap['units']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr><td><?php echo e($u['code']); ?> — <?php echo e($u['name']); ?></td><td class="center"><?php echo e($u['credits'] + 0); ?></td><td class="center"><?php echo e(avg_fmt($u['average'] ?? null)); ?></td>
                <td class="center"><?php echo e(isset($u['result']) ? __('enums.ue_result.'.$u['result']) : ''); ?></td><td class="center"><?php echo e(($u['credits_earned'] ?? 0) + 0); ?></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <tr><th colspan="4" class="right"><?php echo e(__('Credits earned')); ?></th><th><?php echo e(($snap['credits_earned'] ?? 0) + 0); ?> / <?php echo e(($snap['credits_total'] ?? 0) + 0); ?></th></tr>
    </table>
    <?php endif; ?>
    <table style="margin-top:22px" class="noborder">
        <tr><td class="center"><strong><?php echo e(__('Main teacher')); ?></strong><br><?php echo e($card->schoolClass->mainTeacher?->full_name); ?><br><br><br>________________</td>
            <td class="center"><strong><?php echo e(__('Parent / Guardian')); ?></strong><br><br><br><br>________________</td>
            <td class="center"><strong><?php echo e(__('Head of school')); ?></strong><br><br><br><br>________________</td></tr>
    </table>
    <p class="muted" style="margin-top:10px;font-size:8px"><?php echo e(__('Status')); ?>: <?php echo e(__('enums.status.'.$card->status)); ?> · v<?php echo e($card->version); ?> · <?php echo e(__('Generated on')); ?> <?php echo e(\Carbon\Carbon::parse($snap['generated_at'])->format('d/m/Y H:i')); ?></p>
    <?php if(! $loop->last): ?><div class="page-break"></div><?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/report-card.blade.php ENDPATH**/ ?>