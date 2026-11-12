<div class="contents">
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($d['timeline_start'])): ?>
    <?php
        $startH = (int) substr($d['timeline_start'], 0, 2);
        $endH = (int) substr($d['timeline_end'], 0, 2) ?: 18;
        $nowMin = $isToday ? (now()->hour * 60 + now()->minute) : 0;
        $startMin = $startH * 60;
        $endMin = $endH * 60;
        $shiftMinutes = max($endMin - $startMin, 1);
        $nowPct = $isToday ? max(0, min(100, (($nowMin - $startMin) / $shiftMinutes) * 100)) : 0;

        $stateColorMap = [
            'READY' => 'bg-wfm-success', 'TALKING' => 'bg-wfm-info',
            'WORK' => 'bg-purple-500', 'ACW' => 'bg-purple-500',
            'RESERVED' => 'bg-cyan-500',
            'NOT_READY' => 'bg-amber-500',
            'LUNCH' => 'bg-orange-400', 'NOT_READY_LUNCH' => 'bg-orange-400', 'NOT_READY_ALMUERZO' => 'bg-orange-400',
            'BREAK' => 'bg-yellow-400', 'NOT_READY_BREAK' => 'bg-yellow-400', 'NOT_READY_DESCANSO' => 'bg-yellow-400',
            'LOGOUT' => 'bg-wfm-danger', 'OFFLINE' => 'bg-wfm-danger',
        ];

        $stateLabels = [
            'TALKING' => 'TALKING', 'READY' => 'READY', 'WORK' => 'ACW', 'ACW' => 'ACW',
            'RESERVED' => 'RESERVED', 'NOT_READY' => 'NO DISP',
            'LUNCH' => 'ALMUERZO', 'NOT_READY_LUNCH' => 'ALMUERZO', 'NOT_READY_ALMUERZO' => 'ALMUERZO',
            'BREAK' => 'DESCANSO', 'NOT_READY_BREAK' => 'DESCANSO', 'NOT_READY_DESCANSO' => 'DESCANSO',
            'LOGOUT' => 'OFFLINE', 'OFFLINE' => 'OFFLINE',
        ];

        $sincePct = 0;
        $windowWidth = 100;
        $timelineSegments = collect($d['transitions'] ?? [])
            ->sortBy('transition_time')
            ->filter(fn($t) => ($t['duration'] ?? 0) > 0)
            ->when($isToday, function ($col) use (&$sincePct, &$windowWidth, $startMin, $shiftMinutes) {
                $since = now()->subMinutes(60);
                $sincePct = max(0, min(100, (($since->hour * 60 + $since->minute - $startMin) / $shiftMinutes) * 100));
                $windowWidth = max(1, (60 / $shiftMinutes) * 100);

                return $col->filter(fn($t) => \Carbon\Carbon::parse($t['transition_time'])->greaterThanOrEqualTo($since));
            })
            ->values();

        $totalSegSecs = $timelineSegments->sum('duration') ?: 1;
    ?>
    <div class="card-wfm p-3 sm:p-4">
        <div class="flex items-center text-[10px] text-wfm-surface-muted mb-3">
            <?php if (isset($component)) { $__componentOriginal4a4fffe04433d6d6be16f26ad2650578 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4a4fffe04433d6d6be16f26ad2650578 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'e60dd9d2c3a62d619c9acb38f20d5aa5::icon.clock','data' => ['class' => 'w-3 h-3 mr-1']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('flux::icon.clock'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'w-3 h-3 mr-1']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4a4fffe04433d6d6be16f26ad2650578)): ?>
<?php $attributes = $__attributesOriginal4a4fffe04433d6d6be16f26ad2650578; ?>
<?php unset($__attributesOriginal4a4fffe04433d6d6be16f26ad2650578); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4a4fffe04433d6d6be16f26ad2650578)): ?>
<?php $component = $__componentOriginal4a4fffe04433d6d6be16f26ad2650578; ?>
<?php unset($__componentOriginal4a4fffe04433d6d6be16f26ad2650578); ?>
<?php endif; ?>
            Turno <?php echo e($d['timeline_start']); ?> - <?php echo e($d['timeline_end']); ?>

        </div>

        <div class="overflow-x-auto touch-scroll pb-2">
            <div class="relative h-14 min-w-[460px] sm:min-w-0">
                
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php for($i = 0; $i <= ($endH - $startH); $i++): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php $hPos = ($endH - $startH) > 0 ? ($i / ($endH - $startH)) * 100 : 0; ?>
                    <div class="absolute top-0 border-l border-wfm-surface-border/20" style="left: <?php echo e($hPos); ?>%; height: 0.75rem;"></div>
                    <span class="absolute text-[10px] text-wfm-surface-muted font-mono -ml-2" style="left: <?php echo e($hPos); ?>%;"><?php echo e(sprintf('%02d:00', $startH + $i)); ?></span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                <div class="absolute top-0 right-0 border-l border-wfm-surface-border/20" style="height: 0.75rem;"></div>

                
                <div class="absolute bg-wfm-surface-muted/20 rounded-sm" style="top: 14px; height: 1.25rem; left: 0; right: 0;"></div>

                
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($timelineSegments->isNotEmpty()): ?>
                    <div class="absolute flex gap-px" style="top: 14px; height: 1.25rem; left: <?php echo e($sincePct); ?>%; width: <?php echo e($windowWidth); ?>%;">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $timelineSegments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <?php
                                $st = strtoupper($t['agent_state'] ?? '');
                                $color = $stateColorMap[$st] ?? 'bg-wfm-surface-muted/30';
                                $pct = max(0.3, ($t['duration'] / $totalSegSecs) * 100);
                            ?>
                            <div class="h-full <?php echo e($color); ?> rounded-sm group relative cursor-default"
                                 style="width: <?php echo e($pct); ?>%"
                                 title="<?php echo e($stateLabels[$st] ?? $st); ?>: <?php echo e(gmdate('H:i:s', $t['duration'])); ?>">
                                <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1 hidden group-hover:block z-10">
                                    <div class="bg-wfm-navy-900 text-white text-[10px] rounded px-2 py-1 whitespace-nowrap shadow-lg">
                                        <?php echo e($stateLabels[$st] ?? $st); ?><br>
                                        <?php echo e(\Carbon\Carbon::parse($t['transition_time'])->timezone('America/Panama')->format('H:i')); ?>

                                        · <?php echo e(gmdate('H:i:s', $t['duration'])); ?>

                                    </div>
                                </div>
                            </div>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isToday): ?>
                    <div class="absolute top-0 w-0.5 bg-wfm-danger z-10" style="left: <?php echo e($nowPct); ?>%; height: 3rem;">
                        <span class="absolute -top-3 left-1/2 -translate-x-1/2 text-[9px] text-wfm-danger font-bold whitespace-nowrap">Ahora</span>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>

        
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($timelineSegments->isNotEmpty()): ?>
            <?php
                $seen = [];
                $legend = [];
                foreach ($timelineSegments as $t) {
                    $st = strtoupper($t['agent_state'] ?? '');
                    $label = $stateLabels[$st] ?? $st;
                    if (!in_array($label, $seen) && isset($stateColorMap[$st])) {
                        $seen[] = $label;
                        $legend[] = ['label' => $label, 'color' => $stateColorMap[$st]];
                    }
                }
            ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($legend) > 0): ?>
                <div class="flex flex-wrap gap-x-3 gap-y-1 mt-2">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $legend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $li): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <span class="inline-flex items-center gap-1 text-[10px] text-wfm-surface-muted">
                            <span class="w-2 h-2 rounded-sm <?php echo e($li['color']); ?>"></span>
                            <?php echo e($li['label']); ?>

                        </span>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /var/www/opsis/app/Modules/WfmModule/Providers/../Resources/Views/livewire/my-day/timeline-widget.blade.php ENDPATH**/ ?>