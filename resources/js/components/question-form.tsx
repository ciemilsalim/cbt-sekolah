import { Form } from '@inertiajs/react';
import QuestionController from '@/actions/App/Http/Controllers/QuestionController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

const LABELS = ['A', 'B', 'C', 'D', 'E'] as const;

export type Subject = { id: number; name: string };

export type QuestionData = {
    id: number;
    subject_id: number;
    body: string;
    image_path: string | null;
    options: { label: string; body: string; is_correct: boolean }[];
};

export default function QuestionForm({
    subjects,
    question,
}: {
    subjects: Subject[];
    question?: QuestionData;
}) {
    const action = question
        ? QuestionController.update.form(question.id)
        : QuestionController.store.form();

    const option = (label: string) =>
        question?.options.find((o) => o.label === label);

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            className="space-y-6"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="subject_id">Mata pelajaran</Label>
                        <select
                            id="subject_id"
                            name="subject_id"
                            defaultValue={
                                question?.subject_id ?? subjects[0]?.id
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            {subjects.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {s.name}
                                </option>
                            ))}
                        </select>
                        <InputError message={errors.subject_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="body">Pertanyaan</Label>
                        <Textarea
                            id="body"
                            name="body"
                            rows={4}
                            defaultValue={question?.body}
                            placeholder="Tulis pertanyaan..."
                        />
                        <InputError message={errors.body} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="image">Gambar (opsional)</Label>
                        <Input
                            id="image"
                            name="image"
                            type="file"
                            accept="image/*"
                        />
                        <InputError message={errors.image} />
                    </div>

                    <fieldset className="grid gap-3">
                        <legend className="mb-2 text-sm font-medium">
                            Opsi jawaban (pilih satu kunci)
                        </legend>

                        {LABELS.map((label) => (
                            <div key={label} className="grid gap-1">
                                <div className="flex items-center gap-3">
                                    <input
                                        type="radio"
                                        name="correct"
                                        value={label}
                                        defaultChecked={
                                            option(label)?.is_correct
                                        }
                                        aria-label={`Kunci ${label}`}
                                        className="size-4 accent-primary"
                                    />
                                    <span className="w-5 font-semibold">
                                        {label}
                                    </span>
                                    <Input
                                        name={`options[${label}]`}
                                        defaultValue={option(label)?.body}
                                        placeholder={
                                            label === 'E'
                                                ? 'Opsional'
                                                : `Opsi ${label}`
                                        }
                                    />
                                </div>
                                <InputError
                                    className="ml-12"
                                    message={errors[`options.${label}`]}
                                />
                            </div>
                        ))}

                        <InputError message={errors.correct} />
                    </fieldset>

                    <Button disabled={processing}>
                        {question ? 'Simpan perubahan' : 'Simpan soal'}
                    </Button>
                </>
            )}
        </Form>
    );
}
