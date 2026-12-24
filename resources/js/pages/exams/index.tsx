import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/exams';

type Exam = {
    id: number;
    title: string;
    token: string;
    starts_at: string;
    duration_minutes: number;
    questions_count: number;
    subject: { id: number; name: string };
};

const waktu = (iso: string) =>
    new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

export default function ExamIndex({ exams }: { exams: Exam[] }) {
    return (
        <>
            <Head title="Ujian" />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading title="Ujian" description="Bagikan token kepada siswa saat ujian dimulai" />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Buat ujian
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    {exams.map((exam) => (
                        <div key={exam.id} className="rounded-xl border p-5">
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <p className="font-semibold">{exam.title}</p>
                                    <p className="text-sm text-muted-foreground">
                                        {waktu(exam.starts_at)} · {exam.duration_minutes} menit · {exam.questions_count} soal
                                    </p>
                                </div>
                                <Badge variant="secondary">{exam.subject.name}</Badge>
                            </div>
                            <p className="mt-4 font-mono text-3xl font-bold tracking-[0.3em]">{exam.token}</p>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}

ExamIndex.layout = {
    breadcrumbs: [{ title: 'Ujian', href: index() }],
};
