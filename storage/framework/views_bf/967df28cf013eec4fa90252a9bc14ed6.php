<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<style>
    .slip { border: 1px dashed #777; padding: 8px 10px; height: 128px; vertical-align: top; width: 50%; }
    .slip h3 { margin: 0 0 4px; font-size: 11px; }
    .code { font-family: DejaVu Sans Mono, monospace; font-size: 13px; font-weight: bold; letter-spacing: 1px; }
    .grid td { border: 0; padding: 4px; }
</style></head><body>
<?php echo $__env->make('pdf._header', ['title' => __('Student access slips').' — '.$class->name], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<p class="muted"><?php echo e(__('Cut along the dotted lines and give each student his slip. The student signs in with the matricule alone, on the "Student" tab of the login page.')); ?></p>
<table class="grid">
<?php $__currentLoopData = collect($slips)->chunk(2); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pair): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <tr>
    <?php $__currentLoopData = $pair; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slip): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <td><div class="slip">
            <h3><?php echo e($school->name); ?> — <?php echo e(__('Student space')); ?></h3>
            <div><strong><?php echo e($slip['student']->full_name); ?></strong> · <?php echo e($class->name); ?> · <?php echo e($year->name); ?></div>
            <table class="noborder" style="margin-top:6px">
                <tr><td style="width:42%"><?php echo e(__('Matricule')); ?></td><td class="code"><?php echo e($slip['student']->matricule); ?></td></tr>
            </table>
            <div class="muted" style="margin-top:6px;font-size:8.5px"><?php echo e(__('Sign in at :url, "Student" tab.', ['url' => $url])); ?></div>
        </div></td>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php if($pair->count() === 1): ?><td></td><?php endif; ?>
    </tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</table>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/student-access-slips.blade.php ENDPATH**/ ?>