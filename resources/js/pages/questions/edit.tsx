import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import QuestionForm, {
    type QuestionData,
    type Subject,
} from '@/components/question-form';
import { index } from '@/routes/questions';

export default function QuestionEdit({
    question,
    subjects,
}: {
    question: QuestionData;
    subjects: Subject[];
}) {
    return (
        <>
            <Head title="Ubah soal" />

            <div className="max-w-3xl space-y-6 p-4">
                <Heading
                    title="Ubah soal"
                    description={`Soal nomor ${question.id}`}
                />
                <QuestionForm subjects={subjects} question={question} />
            </div>
        </>
    );
}

QuestionEdit.layout = {
    breadcrumbs: [
        { title: 'Bank Soal', href: index() },
        { title: 'Ubah', href: '#' },
    ],
};
