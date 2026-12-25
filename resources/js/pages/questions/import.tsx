import { Form, Head } from '@inertiajs/react';
import { FileUp } from 'lucide-react';
import QuestionImportController from '@/actions/App/Http/Controllers/QuestionImportController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/questions';

export default function QuestionImport({ header }: { header: string[] }) {
    return (
        <>
            <Head title="Import soal" />

            <div className="max-w-3xl space-y-6 p-4">
                <Heading
                    title="Import soal dari CSV"
                    description="Simpan dari Excel sebagai CSV, lalu upload di sini"
                />

                <div className="rounded-lg border bg-muted/40 p-4 text-sm">
                    <p className="font-medium">
                        Baris pertama harus berisi kolom:
                    </p>
                    <code className="mt-2 block">{header.join(' ; ')}</code>
                    <p className="mt-2 text-muted-foreground">
                        Pemisah titik koma (;) atau koma (,) sama-sama bisa.
                        Kolom e boleh kosong.
                    </p>
                </div>

                <Form
                    {...QuestionImportController.store.form()}
                    className="space-y-4"
                >
                    {({ processing, errors }) => {
                        const rowErrors = Object.entries(errors)
                            .filter(([key]) => key.startsWith('rows.'))
                            .map(([, message]) => message);

                        return (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="file">File CSV</Label>
                                    <Input
                                        id="file"
                                        name="file"
                                        type="file"
                                        accept=".csv,text/csv"
                                    />
                                    <InputError message={errors.file} />
                                </div>

                                {rowErrors.length > 0 && (
                                    <div className="rounded-lg border border-red-500/50 bg-red-500/10 p-4 text-sm">
                                        <p className="font-medium text-red-400">
                                            Tidak ada soal yang disimpan.
                                            Perbaiki baris berikut:
                                        </p>
                                        <ul className="mt-2 list-disc space-y-1 pl-5">
                                            {rowErrors.map((message) => (
                                                <li key={message}>{message}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}

                                <Button disabled={processing}>
                                    <FileUp /> Import
                                </Button>
                            </>
                        );
                    }}
                </Form>
            </div>
        </>
    );
}

QuestionImport.layout = {
    breadcrumbs: [
        { title: 'Bank Soal', href: index() },
        { title: 'Import', href: QuestionImportController.create() },
    ],
};
