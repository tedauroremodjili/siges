
<?php ($tones = ['var(--navy)', 'var(--blue)', 'var(--teal)', '#5B7A99', '#8FA7C0', '#B9C8D8']); ?>
<div class="weights">
    <div class="weights-bar" role="img" aria-label="<?php echo e($workflow->chain()); ?>">
        <?php $__currentLoopData = $workflow->steps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <span style="width:<?php echo e($s->weight); ?>%;background:<?php echo e($tones[$i % count($tones)]); ?>" title="<?php echo e($s->category->label()); ?> · <?php echo e(\App\Domain\Assessment\Models\AssessmentWorkflow::percent($s->weight)); ?>"></span>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <ul class="weights-legend">
        <?php $__currentLoopData = $workflow->steps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li><i style="background:<?php echo e($tones[$i % count($tones)]); ?>"></i><?php echo e($s->category->label()); ?> <strong><?php echo e(\App\Domain\Assessment\Models\AssessmentWorkflow::percent($s->weight)); ?></strong></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
</div>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/assessment/workflows/_weights.blade.php ENDPATH**/ ?>