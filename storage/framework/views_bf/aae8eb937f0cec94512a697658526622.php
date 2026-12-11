
<?php ($r = request()->route()?->getName() ?? ''); ?>
<?php ($menu = \App\Http\Navigation\ModuleMenu::for(auth()->user(), $currentSchool)); ?>
<?php ($isActive = fn ($item) => str_starts_with($r, $item['match'])); ?>
<?php ($current = collect($menu)->first(fn ($g) => collect($g['items'])->contains($isActive))['key'] ?? ($menu[0]['key'] ?? null)); ?>
<?php ($schoolLogo = $currentSchool?->logo_path && \App\Domain\School\Branding\Theme::for($currentSchool)->showLogo); ?>
<?php ($short = ['academic' => 'Academic', 'admin' => 'Admin', 'portal' => 'My year']); ?>
<?php ($railIcon = ['general' => 'megaphone']); ?> 
<aside class="sidebar" id="sidebar">
    <div class="rail">
        <a href="<?php echo e(route('dashboard')); ?>" class="rail-logo" title="<?php echo e($currentSchool?->name ?? 'SIGES'); ?>">
            <img src="<?php echo e($schoolLogo ? asset('storage/'.$currentSchool->logo_path) : asset('logo-emblem.png')); ?>" alt="<?php echo e($currentSchool?->name ?? 'SIGES'); ?>">
        </a>
        <a href="<?php echo e(route('dashboard')); ?>" class="rail-btn <?php echo e($r === 'dashboard' ? 'active' : ''); ?>" title="<?php echo e(__('Dashboard')); ?>">
            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'home']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'home']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><span><?php echo e(__('Home')); ?></span>
        </a>
        <?php $__currentLoopData = $menu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <button type="button" class="rail-btn <?php echo e($g['key'] === $current && $r !== 'dashboard' ? 'active' : ''); ?>" data-group="<?php echo e($g['key']); ?>" title="<?php echo e(__($g['label'])); ?>" aria-controls="panel-<?php echo e($g['key']); ?>">
                <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => $railIcon[$g['key']] ?? $g['icon']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($railIcon[$g['key']] ?? $g['icon'])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><span><?php echo e(__($short[$g['key']] ?? $g['label'])); ?></span>
            </button>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <button type="button" class="rail-btn rail-collapse" data-panel-toggle aria-controls="sidebar-panel" aria-expanded="true"
                title="<?php echo e(__('Collapse the menu')); ?>" data-label-open="<?php echo e(__('Collapse the menu')); ?>" data-label-closed="<?php echo e(__('Expand the menu')); ?>">
            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'chevron']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'chevron']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><span class="sr-only"><?php echo e(__('Collapse the menu')); ?></span>
        </button>
    </div>

    <div class="panel" id="sidebar-panel">
        <div class="panel-head">
            
            <span class="panel-sigle"><?php echo e($currentSchool?->code ?? 'SIGES'); ?></span>
            <strong><?php echo e($currentSchool?->name ?? __('SIGES platform')); ?></strong>
        </div>
        <?php $__currentLoopData = $menu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <nav class="panel-group" id="panel-<?php echo e($g['key']); ?>" data-group="<?php echo e($g['key']); ?>" <?php if($g['key'] !== $current): ?> hidden <?php endif; ?>>
                <h6><?php echo e(__($g['label'])); ?></h6>
                <?php $__currentLoopData = $g['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route($item['route'])); ?>" class="nav <?php echo e($isActive($item) ? 'active' : ''); ?>">
                        <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => $item['icon']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($item['icon'])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                        <span><?php echo e(__($item['label'])); ?><small><?php echo e(__($item['hint'])); ?></small></span>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </nav>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <div class="side-foot"><?php echo e(__('Learn')); ?> · <?php echo e(__('Succeed')); ?> · <?php echo e(__('Grow')); ?></div>
    </div>
</aside>
<div class="side-backdrop" onclick="document.body.classList.remove('nav-open')"></div>
<script>
    // Rail buttons switch the panel to the chosen module without leaving the page.
    // The panel can be collapsed (button at the bottom of the rail, or the active module again)
    // and comes back when a module is chosen; the choice is remembered on this device.
    (function () {
        const side = document.getElementById('sidebar');
        const root = document.documentElement;
        const toggle = side.querySelector('[data-panel-toggle]');
        const desktop = matchMedia('(min-width: 901px)');
        const sync = function () {
            const closed = root.classList.contains('panel-collapsed');
            const label = closed ? toggle.dataset.labelClosed : toggle.dataset.labelOpen;
            toggle.setAttribute('aria-expanded', closed ? 'false' : 'true');
            toggle.title = label;
            toggle.querySelector('.sr-only').textContent = label;
        };
        const setCollapsed = function (closed) {
            root.classList.toggle('panel-collapsed', closed);
            try { localStorage.setItem('siges.panel', closed ? 'collapsed' : 'open'); } catch (e) {}
            sync();
        };
        toggle.addEventListener('click', () => setCollapsed(! root.classList.contains('panel-collapsed')));
        side.querySelectorAll('.rail-btn[data-group]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const visible = side.querySelector('.panel-group:not([hidden])');
                if (desktop.matches && ! root.classList.contains('panel-collapsed') && visible && visible.dataset.group === btn.dataset.group && btn.classList.contains('active')) {
                    setCollapsed(true);
                    return;
                }
                side.querySelectorAll('.rail-btn').forEach((b) => b.classList.toggle('active', b === btn));
                side.querySelectorAll('.panel-group').forEach((p) => { p.hidden = p.dataset.group !== btn.dataset.group; });
                setCollapsed(false);
            });
        });
        sync();
    })();
</script>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/partials/sidebar.blade.php ENDPATH**/ ?>