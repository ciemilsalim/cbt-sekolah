import { Form, Head, Link } from '@inertiajs/react';
import { FileUp, Pencil, Plus, Trash2 } from 'lucide-react';
import QuestionController from '@/actions/App/Http/Controllers/QuestionController';
import QuestionImportController from '@/actions/App/Http/Controllers/QuestionImportController';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { create, edit, index } from '@/routes/questions';

type Row = {
    id: number;
    body: string;
    options_count: number;
    subject: { id: number; name: string };
};

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export default function QuestionIndex({
    questions,
}: {
    questions: Paginated<Row>;
}) {
    return (
        <>
            <Head title="Bank Soal" />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Bank Soal"
                        description="Soal pilihan ganda untuk ujian"
                    />
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={QuestionImportController.create()}>
                                <FileUp /> Import CSV
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href={create()}>
                                <Plus /> Tambah soal
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="p-3">No</th>
                                <th className="p-3">Pertanyaan</th>
                                <th className="p-3">Mapel</th>
                                <th className="p-3">Opsi</th>
                                <th className="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {questions.data.map((q) => (
                                <tr key={q.id} className="border-t">
                                    <td className="p-3 text-muted-foreground">
                                        {q.id}
                                    </td>
                                    <td className="max-w-md truncate p-3">
                                        {q.body}
                                    </td>
                                    <td className="p-3">
                                        <Badge variant="secondary">
                                            {q.subject.name}
                                        </Badge>
                                    </td>
                                    <td className="p-3">{q.options_count}</td>
                                    <td className="p-3">
                                        <div className="flex justify-end gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link href={edit(q.id)}>
                                                    <Pencil /> Ubah
                                                </Link>
                                            </Button>
                                            <DeleteQuestion id={q.id} />
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div className="flex items-center justify-between text-sm text-muted-foreground">
                    <span>
                        Halaman {questions.current_page} dari{' '}
                        {questions.last_page}
                    </span>
                    <div className="flex gap-2">
                        {questions.prev_page_url && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={questions.prev_page_url}>
                                    Sebelumnya
                                </Link>
                            </Button>
                        )}
                        {questions.next_page_url && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={questions.next_page_url}>
                                    Berikutnya
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

function DeleteQuestion({ id }: { id: number }) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="destructive" size="sm">
                    <Trash2 /> Hapus
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Hapus soal ini?</DialogTitle>
                <DialogDescription>
                    Soal dan semua opsinya akan dihapus permanen.
                </DialogDescription>

                <Form
                    {...QuestionController.destroy.form(id)}
                    options={{ preserveScroll: true }}
                >
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button variant="secondary">Batal</Button>
                            </DialogClose>
                            <Button variant="destructive" disabled={processing}>
                                Hapus
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

QuestionIndex.layout = {
    breadcrumbs: [{ title: 'Bank Soal', href: index() }],
};
