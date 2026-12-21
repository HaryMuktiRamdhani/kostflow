<x-filament-widgets::widget>
    <style>
        .kf-floor {
            --kf-card-bg: #ffffff;
            --kf-border: #e5e7eb;
            --kf-text: #111827;
            --kf-muted: #6b7280;
            --kf-pill-bg: #f3f4f6;
            --kf-avail-bg: rgba(16, 185, 129, 0.08);
            --kf-avail-bd: rgba(16, 185, 129, 0.35);
            --kf-avail-tx: #065f46;
            --kf-book-bg: rgba(245, 158, 11, 0.09);
            --kf-book-bd: rgba(245, 158, 11, 0.4);
            --kf-book-tx: #92400e;
            --kf-occ-bg: rgba(14, 165, 233, 0.08);
            --kf-occ-bd: rgba(14, 165, 233, 0.35);
            --kf-occ-tx: #075985;
            --kf-mnt-bg: rgba(244, 63, 94, 0.09);
            --kf-mnt-bd: rgba(244, 63, 94, 0.4);
            --kf-mnt-tx: #9f1239;
        }
        .dark .kf-floor {
            --kf-card-bg: #18181b;
            --kf-border: rgba(255, 255, 255, 0.09);
            --kf-text: #f4f4f5;
            --kf-muted: #a1a1aa;
            --kf-pill-bg: rgba(255, 255, 255, 0.08);
            --kf-avail-bg: rgba(16, 185, 129, 0.14);
            --kf-avail-bd: rgba(16, 185, 129, 0.42);
            --kf-avail-tx: #6ee7b7;
            --kf-book-bg: rgba(245, 158, 11, 0.14);
            --kf-book-bd: rgba(245, 158, 11, 0.42);
            --kf-book-tx: #fcd34d;
            --kf-occ-bg: rgba(14, 165, 233, 0.14);
            --kf-occ-bd: rgba(14, 165, 233, 0.42);
            --kf-occ-tx: #7dd3fc;
            --kf-mnt-bg: rgba(244, 63, 94, 0.14);
            --kf-mnt-bd: rgba(244, 63, 94, 0.42);
            --kf-mnt-tx: #fda4af;
        }
        .kf-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 20px;
        }
        .kf-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--kf-text);
            margin: 0;
        }
        .kf-subtitle {
            font-size: 12.5px;
            color: var(--kf-muted);
            margin: 2px 0 0;
        }
        .kf-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            font-size: 12px;
            font-weight: 500;
            color: var(--kf-muted);
        }
        .kf-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .kf-dot {
            width: 9px;
            height: 9px;
            border-radius: 999px;
            display: inline-block;
        }
        .kf-dot-pulse {
            animation: kfPulse 1.8s ease-in-out infinite;
        }
        @keyframes kfPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.82); }
        }
        .kf-prop + .kf-prop {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid var(--kf-border);
        }
        .kf-prop-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }
        .kf-prop-name {
            font-size: 14px;
            font-weight: 600;
            color: var(--kf-text);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .kf-badge {
            font-size: 10.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--kf-pill-bg);
            color: var(--kf-muted);
        }
        .kf-floor-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--kf-muted);
            margin: 12px 0 8px;
        }
        .kf-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(145px, 1fr));
            gap: 10px;
        }
        .kf-room {
            appearance: none;
            width: 100%;
            text-align: left;
            padding: 13px 14px;
            border-radius: 12px;
            border: 1px solid var(--kf-border);
            background: var(--kf-card-bg);
            cursor: pointer;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .kf-room:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -8px rgba(0, 0, 0, 0.35);
        }
        .kf-room:active {
            transform: scale(0.98);
        }
        .kf-room.available { background: var(--kf-avail-bg); border-color: var(--kf-avail-bd); color: var(--kf-avail-tx); }
        .kf-room.booked { background: var(--kf-book-bg); border-color: var(--kf-book-bd); color: var(--kf-book-tx); }
        .kf-room.occupied { background: var(--kf-occ-bg); border-color: var(--kf-occ-bd); color: var(--kf-occ-tx); }
        .kf-room.maintenance { background: var(--kf-mnt-bg); border-color: var(--kf-mnt-bd); color: var(--kf-mnt-tx); }
        .kf-room-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }
        .kf-room-no {
            font-size: 15px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .kf-room-status {
            font-size: 11.5px;
            opacity: 0.85;
        }
        .kf-room-price {
            font-size: 12.5px;
            font-weight: 600;
            margin-top: 6px;
            font-variant-numeric: tabular-nums;
        }
        .kf-drawer-backdrop {
            position: fixed;
            inset: 0;
            z-index: 90;
            background: rgba(0, 0, 0, 0.55);
            backdrop-filter: blur(4px);
            display: flex;
            justify-content: flex-end;
        }
        .kf-drawer-panel {
            width: 100%;
            max-width: 380px;
            height: 100%;
            background: var(--kf-card-bg);
            color: var(--kf-text);
            border-left: 1px solid var(--kf-border);
            padding: 24px;
            box-shadow: -12px 0 36px rgba(0, 0, 0, 0.35);
            display: flex;
            flex-direction: column;
            gap: 18px;
            overflow-y: auto;
        }
        .kf-drawer-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--kf-border);
        }
        .kf-close-btn {
            background: transparent;
            border: 1px solid var(--kf-border);
            color: var(--kf-muted);
            width: 32px;
            height: 32px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        .kf-close-btn:hover {
            color: var(--kf-text);
            background: var(--kf-pill-bg);
        }
        .kf-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 14px;
            border-radius: 12px;
            background: var(--kf-pill-bg);
        }
        .kf-info-label {
            font-size: 11px;
            color: var(--kf-muted);
        }
        .kf-info-val {
            font-size: 13.5px;
            font-weight: 600;
            margin-top: 2px;
            font-variant-numeric: tabular-nums;
        }
        .kf-tenant-box {
            padding: 14px;
            border-radius: 12px;
            background: var(--kf-occ-bg);
            border: 1px solid var(--kf-occ-bd);
        }
        .kf-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .kf-chip {
            font-size: 12px;
            font-weight: 500;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--kf-pill-bg);
            color: var(--kf-text);
        }
    </style>

    <x-filament::section>
        <div
            class="kf-floor"
            x-data="{ selectedRoom: null }"
            @keydown.escape.window="selectedRoom = null"
        >
            <div class="kf-header">
                <div>
                    <h2 class="kf-title">Denah Lantai Interaktif</h2>
                    <p class="kf-subtitle">Klik kamar untuk melihat detail harga, fasilitas, dan penyewa aktif.</p>
                </div>
                <div class="kf-legend">
                    <span class="kf-legend-item"><span class="kf-dot" style="background:#10b981;"></span>Tersedia</span>
                    <span class="kf-legend-item"><span class="kf-dot" style="background:#f59e0b;"></span>Dipesan</span>
                    <span class="kf-legend-item"><span class="kf-dot" style="background:#0ea5e9;"></span>Terisi</span>
                    <span class="kf-legend-item"><span class="kf-dot" style="background:#f43f5e;"></span>Perbaikan</span>
                </div>
            </div>

            @foreach ($properties as $property)
                <div class="kf-prop">
                    <div class="kf-prop-head">
                        <div class="kf-prop-name">
                            {{ $property->name }}
                            <span class="kf-badge">{{ $property->type }}</span>
                        </div>
                        <span class="kf-subtitle" style="margin:0;">{{ $property->city }}</span>
                    </div>

                    @foreach ($property->rooms->groupBy('floor') as $floor => $rooms)
                        <div class="kf-floor-label">Lantai {{ $floor }}</div>
                        <div class="kf-grid">
                            @foreach ($rooms as $room)
                                @php
                                    $activeLease = $room->leases->first();
                                    $dotHex = match ($room->status) {
                                        'available' => '#10b981',
                                        'booked' => '#f59e0b',
                                        'occupied' => '#0ea5e9',
                                        'maintenance' => '#f43f5e',
                                        default => '#9ca3af',
                                    };
                                    $pulse = in_array($room->status, ['booked', 'maintenance']) ? 'kf-dot-pulse' : '';
                                    $statusLabel = match ($room->status) {
                                        'available' => 'Tersedia',
                                        'booked' => 'Dipesan',
                                        'occupied' => 'Terisi',
                                        'maintenance' => 'Perbaikan',
                                        default => ucfirst($room->status),
                                    };
                                    $payload = [
                                        'property' => $property->name,
                                        'number' => $room->room_number,
                                        'floor' => $room->floor,
                                        'size' => $room->size ?? '-',
                                        'status' => $statusLabel,
                                        'price' => 'Rp '.number_format($room->monthly_price, 0, ',', '.'),
                                        'deposit' => 'Rp '.number_format($room->deposit_amount, 0, ',', '.'),
                                        'facilities' => $room->facilities ?? [],
                                        'tenant' => $activeLease?->tenant?->name ?? null,
                                        'tenantEmail' => $activeLease?->tenant?->email ?? null,
                                    ];
                                @endphp
                                <button
                                    type="button"
                                    class="kf-room {{ $room->status }}"
                                    @click='selectedRoom = @json($payload)'
                                >
                                    <div class="kf-room-top">
                                        <span class="kf-room-no">{{ $room->room_number }}</span>
                                        <span class="kf-dot {{ $pulse }}" style="background:{{ $dotHex }};"></span>
                                    </div>
                                    <span class="kf-room-status">{{ $statusLabel }}</span>
                                    <span class="kf-room-price">Rp {{ number_format($room->monthly_price / 1000, 0, ',', '.') }}rb</span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach

            {{-- Slide-Over Detail Drawer --}}
            <div
                x-show="selectedRoom !== null"
                x-cloak
                x-transition.opacity.duration.200ms
                class="kf-drawer-backdrop"
                @click.self="selectedRoom = null"
            >
                <div
                    x-show="selectedRoom !== null"
                    x-transition:enter="transition ease-out duration-250 transform"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    class="kf-drawer-panel"
                >
                    <div class="kf-drawer-head">
                        <div>
                            <div class="kf-info-label" x-text="selectedRoom?.property"></div>
                            <h3 class="kf-title" style="font-size:20px;margin-top:2px;">
                                Kamar <span x-text="selectedRoom?.number"></span>
                            </h3>
                        </div>
                        <button type="button" class="kf-close-btn" @click="selectedRoom = null">✕</button>
                    </div>

                    <div class="kf-info-grid">
                        <div>
                            <div class="kf-info-label">Status</div>
                            <div class="kf-info-val" x-text="selectedRoom?.status"></div>
                        </div>
                        <div>
                            <div class="kf-info-label">Lantai / Ukuran</div>
                            <div class="kf-info-val">
                                Lt. <span x-text="selectedRoom?.floor"></span> · <span x-text="selectedRoom?.size"></span>
                            </div>
                        </div>
                        <div>
                            <div class="kf-info-label">Harga Sewa</div>
                            <div class="kf-info-val" style="color:#2dd4bf;" x-text="selectedRoom?.price"></div>
                        </div>
                        <div>
                            <div class="kf-info-label">Deposit</div>
                            <div class="kf-info-val" x-text="selectedRoom?.deposit"></div>
                        </div>
                    </div>

                    <template x-if="selectedRoom?.tenant">
                        <div class="kf-tenant-box">
                            <div class="kf-info-label" style="color:#7dd3fc;">Penyewa Aktif / Pemesan</div>
                            <div class="kf-info-val" style="font-size:15px;" x-text="selectedRoom?.tenant"></div>
                            <div class="kf-info-label" style="margin-top:2px;" x-text="selectedRoom?.tenantEmail"></div>
                        </div>
                    </template>

                    <div>
                        <div class="kf-floor-label" style="margin-top:0;">Fasilitas</div>
                        <div class="kf-chips">
                            <template x-for="item in (selectedRoom?.facilities || [])" :key="item">
                                <span class="kf-chip" x-text="item"></span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>