import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import StudentExamController from '@/actions/App/Http/Controllers/StudentExamController';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type Option = { id: number; label: string; body: string };
type Question = { id: number; body: string; options: Option[] };
type Answer = { question_id: number; option_id: number | null; is_doubtful: boolean };

const jam = (s: number) =>
    [Math.floor(s / 3600), Math.floor((s % 3600) / 60), s % 60].map((n) => String(n).padStart(2, '0')).join(':');

export default function UjianShow({
    session,
    questions,
    answers: awal,
    remaining,
}: {
    session: { id: number; exam: string };
    questions: Question[];
    answers: Record<number, Answer>;
    remaining: number;
}) {
    const [nomor, setNomor] = useState(0);
    const [answers, setAnswers] = useState(awal);
    const [sisa, setSisa] = useState(remaining);

    // Timer: sisa detik dari server, dihitung mundur di browser.
    useEffect(() => {
        const selesai = Date.now() + remaining * 1000;
        const id = setInterval(() => {
            setSisa(Math.max(0, Math.round((selesai - Date.now()) / 1000)));
        }, 1000);

        return () => clearInterval(id);
    }, [remaining]);

    const soal = questions[nomor];
    const jawab = answers[soal.id];

    const simpan = (ubah: Partial<Answer>) => {
        const baru = {
            question_id: soal.id,
            option_id: jawab?.option_id ?? null,
            is_doubtful: jawab?.is_doubtful ?? false,
            ...ubah,
        };
        setAnswers({ ...answers, [soal.id]: baru });
        router.put(StudentExamController.answer(session.id), baru, {
            preserveScroll: true,
            preserveState: true,
        });
    };

    const warna = (q: Question, i: number) => {
        const a = answers[q.id];

        return cn(
            'h-10 rounded-md border text-sm font-semibold',
            a?.is_doubtful && 'border-amber-400 bg-amber-400 text-black', // ragu-ragu
            !a?.is_doubtful && a?.option_id && 'border-emerald-500 bg-emerald-500 text-white', // dijawab
            i === nomor && 'ring-2 ring-sky-500 ring-offset-2',
        );
    };

    return (
        <>
            <Head title={session.exam} />

            <div className="grid gap-6 p-4 lg:grid-cols-[1fr_300px]">
                <div className="space-y-5 rounded-xl border p-6">
                    <div className="flex items-center justify-between">
                        <span className="font-semibold">Soal {nomor + 1} dari {questions.length}</span>
                        <span
                            className={cn(
                                'rounded-md px-3 py-1 font-mono text-lg',
                                sisa < 300 ? 'bg-red-600 text-white' : 'bg-muted', // 5 menit terakhir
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
                                className={cn('flex w-full gap-3 rounded-lg border p-3 text-left', jawab?.option_id === o.id && 'border-sky-500 bg-sky-500/10')}
                            >
                                <span className="font-bold">{o.label}.</span> {o.body}
                            </button>
                        ))}
                    </div>

                    <div className="flex items-center justify-between">
                        <Button variant="outline" disabled={nomor === 0} onClick={() => setNomor(nomor - 1)}>
                            Sebelumnya
                        </Button>
                        <Label className="flex items-center gap-2">
                            <Checkbox checked={jawab?.is_doubtful ?? false} onCheckedChange={(v) => simpan({ is_doubtful: v === true })} />
                            Ragu-ragu
                        </Label>
                        <Button disabled={nomor === questions.length - 1} onClick={() => setNomor(nomor + 1)}>
                            Berikutnya
                        </Button>
                    </div>
                </div>

                <div className="space-y-4 rounded-xl border p-4">
                    <div className="font-semibold">Nomor soal</div>
                    <div className="grid grid-cols-5 gap-2">
                        {questions.map((q, i) => (
                            <button key={q.id} type="button" className={warna(q, i)} onClick={() => setNomor(i)}>
                                {i + 1}
                            </button>
                        ))}
                    </div>
                    <Button
                        variant="destructive"
                        className="w-full"
                        onClick={() => confirm('Kirim semua jawaban?') && router.post(StudentExamController.submit(session.id))}
                    >
                        Selesai
                    </Button>
                </div>
            </div>
        </>
    );
}
