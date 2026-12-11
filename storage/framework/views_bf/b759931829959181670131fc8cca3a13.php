<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="theme-color" content="#01285C">
    <title><?php echo $__env->yieldContent('title', 'SIGES'); ?> — <?php echo e($currentSchool?->name ?? 'SIGES'); ?></title>
    <link rel="preload" href="<?php echo e(asset('fonts/inter-latin.woff2')); ?>" as="font" type="font/woff2" crossorigin>
    <link rel="icon" type="image/png" href="<?php echo e(asset('logo.png')); ?>">
    
    <script>try { if (localStorage.getItem('siges.panel') === 'collapsed') document.documentElement.classList.add('panel-collapsed'); } catch (e) {}</script>
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>?v=<?php echo e(@filemtime(public_path('css/app.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/responsive.css')); ?>?v=<?php echo e(@filemtime(public_path('css/responsive.css'))); ?>">
    
    <?php if($currentSchool): ?><style><?php echo \App\Domain\School\Branding\Theme::for($currentSchool)->css(); ?></style><?php endif; ?>
</head>
<body>
<div class="app">
    <?php echo $__env->make('partials.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-toggle" onclick="document.body.classList.toggle('nav-open')" aria-label="<?php echo e(__('Menu')); ?>"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'menu']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'menu']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></button>
            <?php if($currentSchool): ?>
                <span class="school"><?php echo e($currentSchool->name); ?></span>
                <?php ($activeYear = $currentSchool->activeYear()); ?>
                <span class="badge badge-teal hide-sm"><?php echo e($activeYear?->name ?? __('No active year')); ?></span>
            <?php else: ?>
                <span class="school"><?php echo e(__('SIGES platform')); ?></span>
            <?php endif; ?>
            <span class="spacer"></span>
            <div class="locales hide-sm">
                <?php $__currentLoopData = config('siges.locales'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <form method="POST" action="<?php echo e(route('locale', $code)); ?>"><?php echo csrf_field(); ?>
                        <button class="<?php echo e(app()->getLocale() === $code ? 'on' : ''); ?>" title="<?php echo e($label); ?>"><?php echo e(strtoupper($code)); ?></button>
                    </form>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <?php ($unread = auth()->user()->unreadNotifications()->count()); ?>
            <a href="<?php echo e(route('notifications')); ?>" class="icon-btn" title="<?php echo e(__('Notifications')); ?>"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'bell']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'bell']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><?php if($unread): ?><span class="dot"><?php echo e($unread); ?></span><?php endif; ?></a>
            <a href="<?php echo e(route('profile')); ?>" class="user">
                <span class="avatar"><?php echo e(mb_strtoupper(mb_substr(auth()->user()->name, 0, 1))); ?></span>
                <span class="hide-sm"><?php echo e(auth()->user()->name); ?><small><?php echo e(auth()->user()->roleNames()); ?></small></span>
            </a>
            <form method="POST" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button class="icon-btn" title="<?php echo e(__('Log out')); ?>"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'logout']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'logout']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></button></form>
        </header>
        <main class="content">
            <?php echo $__env->make('partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div class="page-head">
                <div>
                    <h1><?php echo $__env->yieldContent('title'); ?></h1>
                    <?php if (! empty(trim($__env->yieldContent('subtitle')))): ?><div class="sub"><?php echo $__env->yieldContent('subtitle'); ?></div><?php endif; ?>
                </div>
                <div class="actions"><?php echo $__env->yieldContent('actions'); ?></div>
            </div>
            <?php echo $__env->yieldContent('content'); ?>
        </main>
    </div>
</div>
<script>
    // Confirmation for destructive / sensitive buttons: <button data-confirm="...">
    document.addEventListener('submit', function (e) {
        const b = e.submitter;
        const msg = (b && b.dataset.confirm) || e.target.dataset.confirm;
        if (msg && !confirm(msg)) e.preventDefault();
    });
</script>
<script src="<?php echo e(asset('js/responsive.js')); ?>?v=<?php echo e(@filemtime(public_path('js/responsive.js'))); ?>"></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/layouts/app.blade.php ENDPATH**/ ?>