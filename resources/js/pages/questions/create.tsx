import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import QuestionForm, { type Subject } from '@/components/question-form';
import { create, index } from '@/routes/questions';

export default function QuestionCreate({ subjects }: { subjects: Subject[] }) {
    return (
        <>
            <Head title="Tambah soal" />

            <div className="max-w-3xl space-y-6 p-4">
                <Heading
                    title="Tambah soal"
                    description="Pilihan ganda, 4–5 opsi, satu kunci"
                />
                <QuestionForm subjects={subjects} />
            </div>
        </>
    );
}

QuestionCreate.layout = {
    breadcrumbs: [
        { title: 'Bank Soal', href: index() },
        { title: 'Tambah', href: create() },
    ],
};
