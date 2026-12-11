<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></head><body>
<?php echo $__env->make('pdf._header', ['title' => __('Timetable')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<h2><?php echo e($title); ?> — <?php echo e($year->name); ?></h2>
<table>
    <tr><th style="width:70px"><?php echo e(__('Time')); ?></th><?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th><?php echo e(day_name($d)); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tr>
    <?php $__currentLoopData = $slots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slot): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr><td><strong><?php echo e($slot); ?></strong></td>
            <?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <td><?php $__currentLoopData = ($entries[$d] ?? collect())->filter(fn ($e) => substr($e->starts_at,0,5).'-'.substr($e->ends_at,0,5) === $slot); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <strong><?php echo e($e->subject->name); ?></strong><br>
                    <?php if($view !== 'class'): ?><?php echo e($e->schoolClass->name); ?><br><?php endif; ?>
                    <?php if($view !== 'teacher' && $e->teacher): ?><span class="muted"><?php echo e($e->teacher->full_name); ?></span><br><?php endif; ?>
                    <?php if($view !== 'room' && $e->classroom): ?><span class="muted"><?php echo e($e->classroom->name); ?></span><?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></td>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</table>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/timetable.blade.php ENDPATH**/ ?>