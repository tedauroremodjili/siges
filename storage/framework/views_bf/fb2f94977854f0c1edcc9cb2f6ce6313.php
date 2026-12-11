<?php $__env->startSection('title', __('My exams')); ?>
<?php $__env->startSection('subtitle', __('Every paper of the evaluation, with your room and your seat.')); ?>
<?php $__env->startSection('content'); ?>
<?php $__empty_1 = true; $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php ($exams = $c['exams']['rows']); ?>
    <?php ($rooms = $exams->pluck('allocation')->filter()->map(fn ($a) => $a->room->classroom->name)->unique()->values()); ?>
    <?php if (isset($component)) { $__componentOriginal163c8ba6efb795223894d5ffef5034f5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal163c8ba6efb795223894d5ffef5034f5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.table','data' => ['title' => ($children->count() > 1 ? $c['student']->full_name.' · ' : '').($c['exams']['evaluation'] ?: __('Exam timetable')),'icon' => 'calendar','count' => $exams->count(),'tableClass' => 'no-stack']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(($children->count() > 1 ? $c['student']->full_name.' · ' : '').($c['exams']['evaluation'] ?: __('Exam timetable'))),'icon' => 'calendar','count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($exams->count()),'table-class' => 'no-stack']); ?>
         <?php $__env->slot('actions', null, []); ?> 
            <?php if($rooms->isNotEmpty()): ?><span class="small muted"><?php echo e(trans_choice('Your room|Your rooms', $rooms->count())); ?> :</span> <?php $__currentLoopData = $rooms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><span class="badge badge-blue"><?php echo e($r); ?></span> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?> <?php endif; ?>
            <?php if($exams->isNotEmpty()): ?><a class="btn btn-sm btn-primary" href="<?php echo e(route('portal.exams.pdf', $c['student'])); ?>" target="_blank" rel="noopener"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'print','size' => '14']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'print','size' => '14']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><?php echo e(__('Print my exam timetable')); ?></a><?php endif; ?>
         <?php $__env->endSlot(); ?>
         <?php $__env->slot('head', null, []); ?> <th><?php echo e(__('Date')); ?></th><th><?php echo e(__('Time')); ?></th><th><?php echo e(__('Exam')); ?></th><th><?php echo e(__('Room')); ?></th><th class="num"><?php echo e(__('Seat')); ?></th> <?php $__env->endSlot(); ?>
        <?php $__empty_2 = true; $__currentLoopData = $exams->groupBy(fn ($row) => $row['session']->held_on->toDateString()); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $day => $rows): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
            <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($session = $row['session']); ?>
                <tr <?php if($row['done']): ?> style="opacity:.6" <?php endif; ?>>
                    <?php if($loop->first): ?><td rowspan="<?php echo e($rows->count()); ?>" class="nowrap" style="vertical-align:top"><strong><?php echo e(\Illuminate\Support\Str::ucfirst($session->held_on->translatedFormat('l j F'))); ?></strong><?php if($row['done']): ?><br><span class="badge badge-gray"><?php echo e(__('Done')); ?></span><?php endif; ?></td><?php endif; ?>
                    <td class="nowrap"><?php echo e($session->timeRange()); ?></td>
                    <td><strong><?php echo e($session->subjects->pluck('name')->join(', ') ?: $session->name); ?></strong><?php if($session->subjects->isNotEmpty()): ?><br><span class="small muted"><?php echo e($session->name); ?></span><?php endif; ?></td>
                    <?php if($row['allocation']): ?>
                        <td><strong><?php echo e($row['allocation']->room->classroom->name); ?></strong><?php if (! ($row['confirmed'])): ?><br><span class="small muted"><?php echo e(__('to be confirmed')); ?></span><?php endif; ?></td>
                        <td class="num"><strong><?php echo e($row['allocation']->seat_number); ?></strong></td>
                    <?php else: ?>
                        <td colspan="2"><span class="muted small"><?php echo e(__('Room not assigned yet')); ?></span></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
            <?php if (isset($component)) { $__componentOriginal4f22a152e0729cd34293e65bd200d933 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4f22a152e0729cd34293e65bd200d933 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.empty','data' => ['colspan' => 5,'message' => __('No exam planned for your class yet.'),'icon' => 'calendar']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['colspan' => 5,'message' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No exam planned for your class yet.')),'icon' => 'calendar']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4f22a152e0729cd34293e65bd200d933)): ?>
<?php $attributes = $__attributesOriginal4f22a152e0729cd34293e65bd200d933; ?>
<?php unset($__attributesOriginal4f22a152e0729cd34293e65bd200d933); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4f22a152e0729cd34293e65bd200d933)): ?>
<?php $component = $__componentOriginal4f22a152e0729cd34293e65bd200d933; ?>
<?php unset($__componentOriginal4f22a152e0729cd34293e65bd200d933); ?>
<?php endif; ?>
        <?php endif; ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $attributes = $__attributesOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $component = $__componentOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__componentOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <?php echo $__env->make('portal._empty', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\HP\Documents\siges\resources\views/portal/exams.blade.php ENDPATH**/ ?>