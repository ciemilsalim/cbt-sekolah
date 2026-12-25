import { Head, router } from '@inertiajs/react';
import { Download, RotateCcw } from 'lucide-react';
import RekapController from '@/actions/App/Http/Controllers/RekapController';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/exams';

type Baris = {
    session_id: number | null;
    nama: string;
    status: 'Belum ikut' | 'Mengerjakan' | 'Selesai';
    nilai: string | null;
    pelanggaran: number;
    terkunci: boolean;
};

type Props = {
    exam: { id: number; title: string };
    kelas: { id: number; name: string }[];
    pilih: number | null;
    baris: Baris[];
};

const warna = {
    'Belum ikut': 'outline',
    Mengerjakan: 'secondary',
    Selesai: 'default',
} as const;

export default function Rekap({ exam, kelas, pilih, baris }: Props) {
    const dinilai = baris.filter((b) => b.nilai !== null);
    const total = dinilai.reduce((t, b) => t + Number(b.nilai), 0);
    const rata = dinilai.length ? total / dinilai.length : 0;

    const gantiKelas = (id: number) =>
        router.get(
            RekapController.show(exam.id),
            { kelas: id },
            { preserveState: true },
        );

    const reset = (sessionId: number) =>
        router.post(
            RekapController.reset(sessionId),
            {},
            { preserveScroll: true },
        );

    return (
        <>
            <Head title={`Rekap ${exam.title}`} />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={`Rekap: ${exam.title}`}
                        description={`Rata-rata ${rata.toFixed(1)} · ${dinilai.length} dari ${baris.length} siswa selesai`}
                    />
                    <Button asChild variant="outline">
                        <a
                            href={RekapController.export.url(exam.id, {
                                query: { kelas: pilih },
                            })}
                        >
                            <Download /> Ekspor Excel
                        </a>
                    </Button>
                </div>

                <div className="flex gap-2">
                    {kelas.map((k) => (
                        <Button
                            key={k.id}
                            size="sm"
                            variant={k.id === pilih ? 'default' : 'outline'}
                            onClick={() => gantiKelas(k.id)}
                        >
                            Kelas {k.name}
                        </Button>
                    ))}
                </div>

                <table className="w-full text-sm">
                    <thead className="border-b text-left text-muted-foreground">
                        <tr>
                            <th className="py-2">No</th>
                            <th>Nama</th>
                            <th>Status</th>
                            <th className="text-right">Nilai</th>
                            <th className="text-right">Pelanggaran</th>
                            <th />
                        </tr>
                    </thead>
                    <tbody>
                        {baris.map((b, i) => (
                            <tr key={i} className="border-b">
                                <td className="py-2">{i + 1}</td>
                                <td>{b.nama}</td>
                                <td>
                                    <Badge variant={warna[b.status]}>
                                        {b.status}
                                    </Badge>
                                </td>
                                <td className="text-right font-semibold">
                                    {b.nilai ?? '-'}
                                </td>
                                <td
                                    className={
                                        b.pelanggaran > 0
                                            ? 'text-right font-semibold text-red-500'
                                            : 'text-right'
                                    }
                                >
                                    {b.pelanggaran}
                                </td>
                                <td className="text-right">
                                    {b.terkunci && b.session_id && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => reset(b.session_id!)}
                                        >
                                            <RotateCcw /> Reset perangkat
                                        </Button>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}

Rekap.layout = {
    breadcrumbs: [{ title: 'Ujian', href: index() }],
};
