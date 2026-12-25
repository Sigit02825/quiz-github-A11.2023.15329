<x-layouts.app title="Riwayat Pendaftaran Poli">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-slate-800">
            Riwayat Pendaftaran Poli
        </h2>
    </div>

    {{-- Card --}}
    <div class="card bg-base-100 shadow-md rounded-2 border">
        <div class="card-body p-0">

            <div class="overflow-x-auto">
                <table class="table table-zebra w-full">

                    {{-- Head --}}
                    <thead class="bg-slate-100 text-slate-500 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4">No</th>
                            <th class="px-6 py-4">Nama Poli</th>
                            <th class="px-6 py-4">Nama Dokter</th>
                            <th class="px-6 py-4">Tanggal Jadwal</th>
                            <th class="px-6 py-4">No. Antrian</th>
                            <th class="px-6 py-4">Status Pemeriksaan</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>

                    {{-- Body --}}
                    <tbody>
                        @forelse($riwayat as $item)
                        @php
                            $jadwal = $item->jadwalPeriksa;
                            $dokter = $jadwal?->dokter;
                            $poli = $dokter?->poli;
                            $periksa = $item->periksas->first();
                        @endphp
                        <tr class="hover:bg-slate-50 transition">

                            <td class="px-6 py-4 text-slate-500">
                                {{ $loop->iteration }}
                            </td>

                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ $poli->nama_poli ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-slate-700">
                                {{ $dokter->nama ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-slate-500">
                                <div class="font-semibold text-slate-700">
                                    {{ $item->created_at ? $item->created_at->format('d/m/Y') : '-' }}
                                </div>
                                @if($jadwal)
                                <div class="text-xs">
                                    {{ $jadwal->hari }},
                                    {{ \Carbon\Carbon::parse($jadwal->jam_mulai)->format('H:i') }} -
                                    {{ \Carbon\Carbon::parse($jadwal->jam_selesai)->format('H:i') }}
                                </div>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-slate-700 font-semibold">
                                {{ $item->no_antrian }}
                            </td>

                            <td class="px-6 py-4">
                                @if($periksa)
                                <span class="badge bg-green-100 text-green-700 border border-green-200 rounded-lg px-3 py-1 text-xs font-semibold">
                                    <i class="fas fa-circle-check mr-1"></i>Sudah Diperiksa
                                </span>
                                @else
                                <span class="badge bg-amber-100 text-amber-700 border border-amber-200 rounded-lg px-3 py-1 text-xs font-semibold">
                                    <i class="fas fa-clock mr-1"></i>Belum Diperiksa
                                </span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-right">
                                @if($periksa)
                                <a href="{{ route('pasien.riwayat.show', $periksa->id) }}"
                                    class="btn btn-sm bg-[#2d4499] hover:bg-[#1e2d6b] text-white border-none rounded-lg px-4">
                                    <i class="fas fa-eye"></i>
                                    Detail
                                </a>
                                @else
                                <span class="text-xs text-slate-400">Menunggu pemeriksaan</span>
                                @endif
                            </td>

                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-14 text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i class="fas fa-inbox text-3xl"></i>
                                    <span>Belum ada riwayat pendaftaran poli</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</x-layouts.app>
