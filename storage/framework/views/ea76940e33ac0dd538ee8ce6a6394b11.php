<?php if (isset($component)) { $__componentOriginalee72545034e8cf911e8a13af3be2f5eb = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalee72545034e8cf911e8a13af3be2f5eb = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.section','data' => ['title' => 'Transiciones Recientes']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Transiciones Recientes']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div class="h-64 overflow-y-auto space-y-0.5">
        <?php $transMaxDur = max(array_map(fn($t) => $t['duration'] ?? 0, $d['transitions'] ?? []) ?: [1]); ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = ($d['transitions'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <?php
                $st = strtoupper($t['agent_state'] ?? '');
                $stColor = match($st) {
                    'READY' => 'bg-wfm-success',
                    'TALKING' => 'bg-wfm-info',
                    'WORK', 'ACW' => 'bg-purple-500',
                    'NOT_READY' => 'bg-wfm-warning',
                    'LOGOUT', 'OFFLINE' => 'bg-wfm-danger',
                    default => 'bg-wfm-surface-muted',
                };
                $dur = $t['duration'] ?? 0;
            ?>
            <div class="flex items-center gap-2 py-1 px-2 rounded hover:bg-wfm-surface/50 text-xs">
                <span class="w-2 h-2 rounded-full <?php echo e($stColor); ?> flex-shrink-0"></span>
                <span class="font-mono text-wfm-surface-muted w-10"><?php echo e(\Carbon\Carbon::parse($t['transition_time'])->timezone('America/Panama')->format('H:i')); ?></span>
                <span class="font-medium flex-1"><?php echo e($st); ?></span>
                <div class="flex items-center gap-1">
                    <div class="h-1.5 bg-wfm-surface rounded-full w-16 overflow-hidden">
                        <div class="h-full rounded-full <?php echo e($stColor); ?>" style="width: <?php echo e(min(100, ($dur / $transMaxDur) * 100)); ?>%"></div>
                    </div>
                    <span class="font-mono text-wfm-surface-muted w-12 text-right"><?php echo e($dur >= 3600 ? gmdate('H:i:s', $dur) : gmdate('i:s', $dur)); ?></span>
                </div>
            </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            <?php if (isset($component)) { $__componentOriginal6ce1038ecff280b1b235f0624f43ae99 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6ce1038ecff280b1b235f0624f43ae99 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.empty','data' => ['icon' => 'clock','message' => 'Sin transiciones','class' => 'h-48']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'clock','message' => 'Sin transiciones','class' => 'h-48']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6ce1038ecff280b1b235f0624f43ae99)): ?>
<?php $attributes = $__attributesOriginal6ce1038ecff280b1b235f0624f43ae99; ?>
<?php unset($__attributesOriginal6ce1038ecff280b1b235f0624f43ae99); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6ce1038ecff280b1b235f0624f43ae99)): ?>
<?php $component = $__componentOriginal6ce1038ecff280b1b235f0624f43ae99; ?>
<?php unset($__componentOriginal6ce1038ecff280b1b235f0624f43ae99); ?>
<?php endif; ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalee72545034e8cf911e8a13af3be2f5eb)): ?>
<?php $attributes = $__attributesOriginalee72545034e8cf911e8a13af3be2f5eb; ?>
<?php unset($__attributesOriginalee72545034e8cf911e8a13af3be2f5eb); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalee72545034e8cf911e8a13af3be2f5eb)): ?>
<?php $component = $__componentOriginalee72545034e8cf911e8a13af3be2f5eb; ?>
<?php unset($__componentOriginalee72545034e8cf911e8a13af3be2f5eb); ?>
<?php endif; ?>
<?php /**PATH /var/www/opsis/app/Modules/WfmModule/Providers/../Resources/Views/livewire/my-day/recent-transitions-widget.blade.php ENDPATH**/ ?>