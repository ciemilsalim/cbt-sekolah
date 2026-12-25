import { Form, Head } from '@inertiajs/react';
import StudentExamController from '@/actions/App/Http/Controllers/StudentExamController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function UjianToken() {
    return (
        <>
            <Head title="Ikut ujian" />

            <div className="mx-auto max-w-md space-y-6 p-4 pt-12">
                <Heading
                    title="Ikut ujian"
                    description="Masukkan token dari guru pengawas"
                />

                <Form
                    {...StudentExamController.join.form()}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="token">Token</Label>
                                <Input
                                    id="token"
                                    name="token"
                                    maxLength={6}
                                    autoComplete="off"
                                    autoFocus
                                    className="h-14 text-center font-mono text-3xl tracking-[0.4em] uppercase"
                                />
                                <InputError message={errors.token} />
                            </div>

                            <Button
                                type="submit"
                                className="w-full"
                                disabled={processing}
                            >
                                Mulai ujian
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
