<?php if($paginator->hasPages()): ?>
<nav class="pagination">
    <?php if($paginator->onFirstPage()): ?><span class="muted">«</span><?php else: ?><a href="<?php echo e($paginator->previousPageUrl()); ?>">«</a><?php endif; ?>
    <?php if(method_exists($paginator, 'lastPage')): ?>
        <?php $__currentLoopData = range(max(1, $paginator->currentPage() - 3), min($paginator->lastPage(), $paginator->currentPage() + 3)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if($p == $paginator->currentPage()): ?><span class="cur"><?php echo e($p); ?></span><?php else: ?><a href="<?php echo e($paginator->url($p)); ?>"><?php echo e($p); ?></a><?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endif; ?>
    <?php if($paginator->hasMorePages()): ?><a href="<?php echo e($paginator->nextPageUrl()); ?>">»</a><?php else: ?><span class="muted">»</span><?php endif; ?>
</nav>
<?php endif; ?>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/partials/pagination.blade.php ENDPATH**/ ?>