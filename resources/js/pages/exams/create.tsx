import { Form, Head } from '@inertiajs/react';
import ExamController from '@/actions/App/Http/Controllers/ExamController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/exams';

type Subject = { id: number; name: string };
type Question = { id: number; subject_id: number; body: string };

export default function ExamCreate({
    subjects,
    questions,
}: {
    subjects: Subject[];
    questions: Question[];
}) {
    return (
        <>
            <Head title="Buat ujian" />

            <div className="max-w-4xl space-y-6 p-4">
                <Heading
                    title="Buat ujian"
                    description="Token dibuat otomatis saat disimpan"
                />

                <Form {...ExamController.store.form()} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="title">Nama ujian</Label>
                                <Input
                                    id="title"
                                    name="title"
                                    placeholder="PH Informatika 8A"
                                />
                                <InputError message={errors.title} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="subject_id">
                                    Mata pelajaran
                                </Label>
                                <select
                                    id="subject_id"
                                    name="subject_id"
                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                >
                                    {subjects.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="starts_at">Mulai</Label>
                                    <Input
                                        id="starts_at"
                                        name="starts_at"
                                        type="datetime-local"
                                    />
                                    <InputError message={errors.starts_at} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="ends_at">Selesai</Label>
                                    <Input
                                        id="ends_at"
                                        name="ends_at"
                                        type="datetime-local"
                                    />
                                    <InputError message={errors.ends_at} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="duration_minutes">
                                        Durasi (menit)
                                    </Label>
                                    <Input
                                        id="duration_minutes"
                                        name="duration_minutes"
                                        type="number"
                                        min={5}
                                        max={300}
                                        defaultValue={60}
                                    />
                                    <InputError
                                        message={errors.duration_minutes}
                                    />
                                </div>
                            </div>

                            <div className="flex gap-6">
                                <Label className="flex items-center gap-2">
                                    <Checkbox
                                        name="shuffle_questions"
                                        defaultChecked
                                    />{' '}
                                    Acak urutan soal
                                </Label>
                                <Label className="flex items-center gap-2">
                                    <Checkbox
                                        name="shuffle_options"
                                        defaultChecked
                                    />{' '}
                                    Acak urutan opsi
                                </Label>
                            </div>

                            <fieldset className="grid gap-2">
                                <legend className="mb-2 text-sm font-medium">
                                    Pilih soal
                                </legend>
                                <div className="max-h-80 overflow-y-auto rounded-lg border">
                                    {questions.map((q) => (
                                        <Label
                                            key={q.id}
                                            className="flex items-center gap-3 border-b p-3 font-normal last:border-0"
                                        >
                                            <Checkbox
                                                name="question_ids[]"
                                                value={String(q.id)}
                                            />
                                            <span className="truncate">
                                                {q.body}
                                            </span>
                                        </Label>
                                    ))}
                                </div>
                                <InputError message={errors.question_ids} />
                            </fieldset>

                            <Button disabled={processing}>Simpan ujian</Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

ExamCreate.layout = {
    breadcrumbs: [
        { title: 'Ujian', href: index() },
        { title: 'Buat', href: create() },
    ],
};
