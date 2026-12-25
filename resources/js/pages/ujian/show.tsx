import { Head, router, useHttp } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import StudentExamController from '@/actions/App/Http/Controllers/StudentExamController';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type Option = { id: number; label: string; body: string };
type Question = { id: number; body: string; options: Option[] };
type Answer = {
    question_id: number;
    option_id: number | null;
    is_doubtful: boolean;
};
type Simpan = { saved_at: string; remaining: number };

const jam = (s: number) =>
    [Math.floor(s / 3600), Math.floor((s % 3600) / 60), s % 60]
        .map((n) => String(n).padStart(2, '0'))
        .join(':');

export default function UjianShow({
    session,
    questions,
    answers: awal,
    remaining,
    pelanggaran: awalPelanggaran,
}: {
    session: { id: number; exam: string };
    questions: Question[];
    answers: Record<number, Answer>;
    remaining: number;
    pelanggaran: number;
}) {
    const [nomor, setNomor] = useState(0);
    const [answers, setAnswers] = useState(awal);
    const [batas, setBatas] = useState(() => Date.now() + remaining * 1000);
    const [sisa, setSisa] = useState(remaining);
    const [status, setStatus] = useState<'tersimpan' | 'menyimpan' | 'gagal'>(
        'tersimpan',
    );
    const terkirim = useRef(false);

    // useHttp: request kecil ke server tanpa memuat ulang halaman
    const http = useHttp<Answer, Simpan>({
        question_id: 0,
        option_id: null,
        is_doubtful: false,
    });

    const kirim = () => {
        if (terkirim.current) return; // jangan kirim dua kali
        terkirim.current = true;
        router.post(StudentExamController.submit(session.id));
    };

    // Timer: hitung mundur ke batas waktu; saat 0, ujian dikirim otomatis.
    useEffect(() => {
        const id = setInterval(() => {
            const s = Math.max(0, Math.round((batas - Date.now()) / 1000));
            setSisa(s);
            if (s === 0) kirim();
        }, 1000);

        return () => clearInterval(id);
    }, [batas]);

    // Anti-curang: catat pindah tab & keluar layar penuh
    const [pelanggaran, setPelanggaran] = useState(awalPelanggaran);
    const [penuh, setPenuh] = useState(false); // awal halaman: belum layar penuh
    const log = useHttp<{ event: string }, { jumlah: number }>({ event: '' });

    const catat = (event: 'pindah_tab' | 'keluar_layar_penuh') => {
        log.submit(StudentExamController.log(session.id), {
            optimistic: () => ({ event }),
            onSuccess: (res) => setPelanggaran(res.jumlah),
        }).catch(() => {});
    };

    useEffect(() => {
        const pindahTab = () => {
            if (document.hidden) catat('pindah_tab');
        };
        const gantiLayar = () => {
            const aktif = document.fullscreenElement !== null;
            setPenuh(aktif);
            if (!aktif) catat('keluar_layar_penuh');
        };

        document.addEventListener('visibilitychange', pindahTab);
        document.addEventListener('fullscreenchange', gantiLayar);

        return () => {
            document.removeEventListener('visibilitychange', pindahTab);
            document.removeEventListener('fullscreenchange', gantiLayar);
        };
    }, []);

    const masukLayarPenuh = () =>
        document.documentElement.requestFullscreen().catch(() => {});

    const soal = questions[nomor];
    const jawab = answers[soal.id];

    const simpan = (ubah: Partial<Answer>) => {
        const baru = {
            question_id: soal.id,
            option_id: jawab?.option_id ?? null,
            is_doubtful: jawab?.is_doubtful ?? false,
            ...ubah,
        };
        const lama = answers;

        setAnswers({ ...answers, [soal.id]: baru }); // optimistic: tampilan langsung berubah
        setStatus('menyimpan');

        http.submit(StudentExamController.answer(session.id), {
            optimistic: () => baru, // data yang dikirim = jawaban baru
            onSuccess: (res) => {
                setStatus('tersimpan');
                setBatas(Date.now() + res.remaining * 1000); // samakan timer dengan server
            },
            onHttpException: (res) => {
                if (res.status === 403) kirim(); // server bilang waktu habis
            },
            onNetworkError: () => {
                setAnswers(lama); // gagal: kembalikan tampilan
                setStatus('gagal');
            },
        }).catch(() => {});
    };

    const warna = (q: Question, i: number) => {
        const a = answers[q.id];

        return cn(
            'h-10 rounded-md border text-sm font-semibold',
            a?.is_doubtful && 'border-amber-400 bg-amber-400 text-black', // ragu-ragu
            !a?.is_doubtful &&
                a?.option_id &&
                'border-emerald-500 bg-emerald-500 text-white', // dijawab
            i === nomor && 'ring-2 ring-sky-500 ring-offset-2',
        );
    };

    return (
        <>
            {!penuh && (
                <div className="fixed inset-0 z-50 flex flex-col items-center justify-center gap-4 bg-background/95 p-6 text-center">
                    <p className="text-xl font-semibold">
                        Ujian dikerjakan dalam layar penuh
                    </p>
                    {pelanggaran > 0 && (
                        <p className="text-red-500">
                            Tercatat {pelanggaran} kali keluar dari ujian.
                        </p>
                    )}
                    <Button size="lg" onClick={masukLayarPenuh}>
                        Masuk layar penuh
                    </Button>
                </div>
            )}
            <Head title={session.exam} />

            <div className="grid gap-6 p-4 lg:grid-cols-[1fr_300px]">
                <div className="space-y-5 rounded-xl border p-6">
                    <div className="flex items-center justify-between">
                        <span className="font-semibold">
                            Soal {nomor + 1} dari {questions.length}
                        </span>
                        <span
                            className={cn(
                                'mr-3 ml-auto text-sm',
                                status === 'gagal'
                                    ? 'text-red-500'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {status === 'menyimpan' && 'Menyimpan…'}
                            {status === 'gagal' &&
                                'Gagal menyimpan, cek koneksi'}
                            {status === 'tersimpan' && 'Tersimpan ✓'}
                        </span>
                        <span
                            className={cn(
                                'rounded-md px-3 py-1 font-mono text-lg',
                                sisa < 300
                                    ? 'bg-red-600 text-white'
                                    : 'bg-muted', // 5 menit terakhir
                            )}
                        >
                            {jam(sisa)}
                        </span>
                    </div>

                    <p className="text-lg">{soal.body}</p>

                    <div className="space-y-2">
                        {soal.options.map((o) => (
                            <button
                                key={o.id}
                                type="button"
                                onClick={() => simpan({ option_id: o.id })}
                                className={cn(
                                    'flex w-full gap-3 rounded-lg border p-3 text-left',
                                    jawab?.option_id === o.id &&
                                        'border-sky-500 bg-sky-500/10',
                                )}
                            >
                                <span className="font-bold">{o.label}.</span>{' '}
                                {o.body}
                            </button>
                        ))}
                    </div>

                    <div className="flex items-center justify-between">
                        <Button
                            variant="outline"
                            disabled={nomor === 0}
                            onClick={() => setNomor(nomor - 1)}
                        >
                            Sebelumnya
                        </Button>
                        <Label className="flex items-center gap-2">
                            <Checkbox
                                checked={jawab?.is_doubtful ?? false}
                                onCheckedChange={(v) =>
                                    simpan({ is_doubtful: v === true })
                                }
                            />
                            Ragu-ragu
                        </Label>
                        <Button
                            disabled={nomor === questions.length - 1}
                            onClick={() => setNomor(nomor + 1)}
                        >
                            Berikutnya
                        </Button>
                    </div>
                </div>

                <div className="space-y-4 rounded-xl border p-4">
                    {pelanggaran > 0 && (
                        <div className="rounded-md bg-red-600/15 p-2 text-sm text-red-500">
                            ⚠ {pelanggaran}× keluar ujian, tercatat untuk guru
                        </div>
                    )}
                    <div className="font-semibold">Nomor soal</div>
                    <div className="grid grid-cols-5 gap-2">
                        {questions.map((q, i) => (
                            <button
                                key={q.id}
                                type="button"
                                className={warna(q, i)}
                                onClick={() => setNomor(i)}
                            >
                                {i + 1}
                            </button>
                        ))}
                    </div>
                    <Button
                        variant="destructive"
                        className="w-full"
                        onClick={() =>
                            confirm('Kirim semua jawaban?') && kirim()
                        }
                    >
                        Selesai
                    </Button>
                </div>
            </div>
        </>
    );
}
