<?php
    $logo = null;
    if ($school->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($school->logo_path)) {
        $logo = 'data:image/png;base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($school->logo_path));
    }
?>
<table class="head" style="margin-bottom:8px">
    <tr>
        <td style="width:70px"><?php if($logo): ?><img src="<?php echo e($logo); ?>" style="max-height:60px;max-width:65px"><?php endif; ?></td>
        <td>
            <h1><?php echo e($school->name); ?></h1>
            <div class="muted"><?php echo e($school->address); ?> <?php echo e($school->city ? '· '.$school->city : ''); ?> <?php echo e($school->country ? '· '.$school->country : ''); ?></div>
            <div class="muted"><?php echo e($school->phone); ?> <?php echo e($school->email ? '· '.$school->email : ''); ?></div>
        </td>
        <td class="right" style="width:200px"><strong><?php echo e($title ?? ''); ?></strong><br><span class="muted"><?php echo e(__('Printed on')); ?> <?php echo e(now()->format('d/m/Y H:i')); ?></span></td>
    </tr>
</table>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/_header.blade.php ENDPATH**/ ?>