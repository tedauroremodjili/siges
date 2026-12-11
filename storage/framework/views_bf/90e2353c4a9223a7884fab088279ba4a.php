
<?php
    use App\Domain\Shared\Lifecycle\WorkflowGuide;
    $transitions = $subject->transitionsFor(auth()->user());
    $history = $subject->statusHistory()->with('user')->limit($limit ?? 15)->get();
    $path = WorkflowGuide::path($type);
    $states = $path ?? array_keys($subject::LIFECYCLE);
    $current = $subject->status;
    $position = $path ? array_search($current, $path, true) : false;
    $meaning = WorkflowGuide::meaning($type, $current);
    $auto = WorkflowGuide::auto($type);
?>
<?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => ['title' => __('Steps and status'),'icon' => 'flow','class' => 'workflow']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Steps and status')),'icon' => 'flow','class' => 'workflow']); ?>
    <?php if($path): ?>
        <ol class="wf-steps" aria-label="<?php echo e(__('Steps')); ?>">
            <?php $__currentLoopData = $path; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($state = $position === false ? 'wf-todo' : ($i < $position ? 'wf-done' : ($i === $position ? 'wf-current' : 'wf-todo'))); ?>
                <li class="wf-step <?php echo e($state); ?>" <?php if($state === 'wf-current'): ?> aria-current="step" <?php endif; ?>>
                    <span class="wf-dot"><?php if($state === 'wf-done'): ?><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'check','size' => '14']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','size' => '14']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><?php else: ?><?php echo e($i + 1); ?><?php endif; ?></span>
                    <span class="wf-label"><?php echo e($subject::statusLabel($step)); ?></span>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ol>
    <?php else: ?>
        <ul class="wf-states" aria-label="<?php echo e(__('Possible statuses')); ?>">
            <?php $__currentLoopData = $states; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $state): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="<?php echo e($state === $current ? 'wf-current' : ''); ?>" <?php if($state === $current): ?> aria-current="true" <?php endif; ?>><?php echo e($subject::statusLabel($state)); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    <?php endif; ?>

    <div class="wf-now">
        <div><?php echo e(__('Current status')); ?> : <?php echo status_badge($current); ?>

            <?php if($path && $position === false): ?><span class="muted small">· <?php echo e(__('outside the usual steps')); ?></span><?php endif; ?></div>
        <?php if($meaning): ?><p><?php echo e($meaning); ?></p><?php endif; ?>
        <?php if($auto): ?><p class="small muted"><?php echo e($auto); ?></p><?php endif; ?>
    </div>

    <?php if(count($transitions)): ?>
        <h3 class="wf-title"><?php echo e(__('What you can do now')); ?></h3>
        <div class="wf-actions">
            <?php $__currentLoopData = $transitions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $to): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ([$label, $effect] = WorkflowGuide::action($type, $current, $to, __('Change to ":status"', ['status' => $subject::statusLabel($to)]))); ?>
                <?php ($forward = $path && $position !== false && array_search($to, $path, true) > $position); ?>
                <form method="POST" action="<?php echo e(route('lifecycle.transition', [$type, $subject->getKey()])); ?>" class="wf-action">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="to" value="<?php echo e($to); ?>">
                    <div class="wf-action-text">
                        <strong><?php echo e($label); ?></strong>
                        <span class="small muted"><?php echo e($effect ?? __('The status becomes ":status".', ['status' => $subject::statusLabel($to)])); ?></span>
                        <?php if($subject->reasonRequiredFor($to)): ?>
                            <input name="reason" required maxlength="1000" placeholder="<?php echo e(__('Reason (required)')); ?>" aria-label="<?php echo e(__('Reason')); ?>">
                        <?php endif; ?>
                    </div>
                    <button class="btn btn-sm <?php echo e($forward ? 'btn-primary' : ''); ?>" data-confirm="<?php echo e($label); ?> ? <?php echo e($effect); ?>"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'arrow-right','size' => '14']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'arrow-right','size' => '14']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><?php echo e($label); ?></button>
                </form>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php elseif($subject->isFinal()): ?>
        <p class="muted small"><?php echo e(__('Last step: no further action is possible.')); ?></p>
    <?php else: ?>
        <p class="muted small"><?php echo e(__('No action is available to you at this step.')); ?></p>
    <?php endif; ?>

    <details class="wf-history">
        <summary><?php echo e(__('History')); ?> <span class="muted">(<?php echo e($history->count()); ?>)</span></summary>
        <?php if($history->isNotEmpty()): ?>
            <ol class="timeline small">
                <?php $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><span class="muted"><?php echo e($h->created_at->format('d/m/Y H:i')); ?></span>
                        <?php echo e($subject::statusLabel($h->from_status)); ?> → <strong><?php echo e($subject::statusLabel($h->to_status)); ?></strong>
                        <?php if($h->user): ?><span class="muted">· <?php echo e($h->user->name); ?></span><?php endif; ?>
                        <?php if($h->reason): ?><br><em><?php echo e($h->reason); ?></em><?php endif; ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ol>
        <?php else: ?>
            <p class="muted small"><?php echo e(__('No status change recorded yet.')); ?></p>
        <?php endif; ?>
    </details>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/partials/lifecycle.blade.php ENDPATH**/ ?>