<div class="contents">
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$isHistorical): ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <?php if (isset($component)) { $__componentOriginalee72545034e8cf911e8a13af3be2f5eb = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalee72545034e8cf911e8a13af3be2f5eb = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.section','data' => ['title' => 'Estado Actual']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Estado Actual']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <div class="space-y-2 text-xs">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = [['TALKING', $d['talk'] ?? 0], ['READY', $d['ready'] ?? 0],
                          ['ACW/WORK', $d['acw'] ?? 0], ['RESERVED', $d['reserved'] ?? 0],
                          ['ALMUERZO', $d['lunch'] ?? 0], ['DESCANSO', $d['break'] ?? 0],
                          ['NOT READY', $d['not_ready'] ?? 0], ['OFFLINE', $d['offline'] ?? 0]]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $seconds]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php
                        $pct = ($d['total_seconds'] ?? 1) > 0 ? round(($seconds / max($d['total_seconds'], 1)) * 100, 1) : 0;
                    ?>
                    <div class="flex items-center gap-2 p-1.5 bg-wfm-surface rounded">
                        <span class="w-16 text-wfm-navy-700 font-medium"><?php echo e($label); ?></span>
                        <div class="flex-1 h-2 bg-wfm-surface-border rounded-full overflow-hidden">
                            <div class="h-full rounded-full <?php echo e(match($label) {
                                'TALKING' => 'bg-wfm-info',
                                'READY' => 'bg-wfm-success',
                                'ACW/WORK' => 'bg-purple-500',
                                'RESERVED' => 'bg-cyan-500',
                                'ALMUERZO', 'DESCANSO' => 'bg-wfm-warning',
                                'NOT READY' => 'bg-amber-500',
                                'OFFLINE' => 'bg-wfm-danger',
                                default => 'bg-wfm-surface-muted',
                            }); ?>" style="width: <?php echo e($pct); ?>%"></div>
                        </div>
                        <span class="font-mono text-wfm-navy-700 w-16 text-right"><?php echo e(gmdate('H:i:s', $seconds)); ?></span>
                        <span class="text-wfm-surface-muted w-10 text-right"><?php echo e($pct); ?>%</span>
                    </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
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

        <?php if (isset($component)) { $__componentOriginalee72545034e8cf911e8a13af3be2f5eb = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalee72545034e8cf911e8a13af3be2f5eb = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.section','data' => ['title' => 'Desglose del TMO (AHT)']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Desglose del TMO (AHT)']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php
                $aht = $d['avg_handle_time'] ?? 0;
                $att = $d['avg_talk_time'] ?? 0;
                $acw = $d['avg_acw_time'] ?? 0;
                $hold = max(0, $aht - $att - $acw);
            ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($aht > 0): ?>
                <div class="flex flex-col gap-4">
                    <div class="flex items-end justify-between">
                        <div class="text-3xl font-bold font-mono leading-none"><?php echo e(number_format($aht, 1)); ?>s</div>
                        <div class="text-xs text-wfm-surface-muted">TMO Promedio Global</div>
                    </div>
                    
                    <div class="flex h-6 rounded-md overflow-hidden bg-wfm-surface border border-wfm-surface-border">
                        <?php
                            $pctAtt = ($att / $aht) * 100;
                            $pctAcw = ($acw / $aht) * 100;
                            $pctHold = ($hold / $aht) * 100;
                        ?>
                        <div class="bg-wfm-info h-full transition-all duration-500" style="width: <?php echo e($pctAtt); ?>%" title="Habla: <?php echo e(number_format($att, 1)); ?>s"></div>
                        <div class="bg-purple-500 h-full transition-all duration-500" style="width: <?php echo e($pctAcw); ?>%" title="Trabajo (ACW): <?php echo e(number_format($acw, 1)); ?>s"></div>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hold > 0): ?>
                            <div class="bg-amber-400 h-full transition-all duration-500" style="width: <?php echo e($pctHold); ?>%" title="Espera: <?php echo e(number_format($hold, 1)); ?>s"></div>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                    
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2 text-xs">
                        <div class="flex flex-col gap-0.5 bg-wfm-surface p-2 rounded border border-wfm-surface-border/50">
                            <div class="flex items-center gap-1.5 text-wfm-surface-muted font-medium">
                                <span class="w-2 h-2 rounded-sm bg-wfm-info"></span>
                                Habla (ATT)
                            </div>
                            <div class="font-mono text-sm font-semibold pl-3.5"><?php echo e(number_format($att, 1)); ?>s <span class="text-[10px] text-wfm-surface-muted font-normal ml-1"><?php echo e(round($pctAtt)); ?>%</span></div>
                        </div>
                        
                        <div class="flex flex-col gap-0.5 bg-wfm-surface p-2 rounded border border-wfm-surface-border/50">
                            <div class="flex items-center gap-1.5 text-wfm-surface-muted font-medium">
                                <span class="w-2 h-2 rounded-sm bg-purple-500"></span>
                                Trabajo (ACW)
                            </div>
                            <div class="font-mono text-sm font-semibold pl-3.5"><?php echo e(number_format($acw, 1)); ?>s <span class="text-[10px] text-wfm-surface-muted font-normal ml-1"><?php echo e(round($pctAcw)); ?>%</span></div>
                        </div>
                        
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hold > 0): ?>
                        <div class="flex flex-col gap-0.5 bg-wfm-surface p-2 rounded border border-wfm-surface-border/50">
                            <div class="flex items-center gap-1.5 text-wfm-surface-muted font-medium">
                                <span class="w-2 h-2 rounded-sm bg-amber-400"></span>
                                Espera (Hold)
                            </div>
                            <div class="font-mono text-sm font-semibold pl-3.5"><?php echo e(number_format($hold, 1)); ?>s <span class="text-[10px] text-wfm-surface-muted font-normal ml-1"><?php echo e(round($pctHold)); ?>%</span></div>
                        </div>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <?php if (isset($component)) { $__componentOriginal6ce1038ecff280b1b235f0624f43ae99 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6ce1038ecff280b1b235f0624f43ae99 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wfm.empty','data' => ['icon' => 'phone','message' => 'No hay llamadas atendidas','class' => 'h-32']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wfm.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'phone','message' => 'No hay llamadas atendidas','class' => 'h-32']); ?>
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
    </div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /var/www/opsis/app/Modules/WfmModule/Providers/../Resources/Views/livewire/my-day/state-distribution-widget.blade.php ENDPATH**/ ?>