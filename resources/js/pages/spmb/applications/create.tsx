import { Head, useForm } from '@inertiajs/react';
import spmb from '@/routes/spmb';

type Props = { religions: string[]; programs: string[] };
export default function CreateApplication({ religions, programs }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        applicant_name: '',
        gender: '',
        religion: '',
        address: '',
        parent_name: '',
        previous_school: '',
        phone: '',
        intended_program: '',
    });
    function field(name: keyof typeof data, label: string, type = 'text') {
        return (
            <label className="block">
                <span className="text-sm font-medium">{label}</span>
                <input
                    type={type}
                    required
                    value={data[name]}
                    onChange={(e) => setData(name, e.target.value)}
                    className="mt-1 w-full rounded border px-3 py-2"
                />
                {errors[name] && (
                    <span className="text-sm text-red-600">{errors[name]}</span>
                )}
            </label>
        );
    }
    return (
        <>
            <Head title="Formulir Pendaftaran SPMB" />
            <main className="mx-auto max-w-2xl px-5 py-12">
                <h1 className="text-3xl font-bold">Formulir Pendaftaran</h1>
                <p className="mt-2 text-slate-600">
                    Data ini digunakan untuk memproses pengajuan SPMB Anda.
                </p>
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        post(spmb.applications.store.url());
                    }}
                    className="mt-8 grid gap-5 sm:grid-cols-2"
                >
                    {field('applicant_name', 'Nama lengkap')}
                    <label className="block">
                        <span className="text-sm font-medium">
                            Jenis kelamin
                        </span>
                        <select
                            required
                            value={data.gender}
                            onChange={(e) => setData('gender', e.target.value)}
                            className="mt-1 w-full rounded border px-3 py-2"
                        >
                            <option value="">Pilih</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                        {errors.gender && (
                            <span className="text-sm text-red-600">
                                {errors.gender}
                            </span>
                        )}
                    </label>
                    <label className="block">
                        <span className="text-sm font-medium">Agama</span>
                        <select
                            required
                            value={data.religion}
                            onChange={(e) =>
                                setData('religion', e.target.value)
                            }
                            className="mt-1 w-full rounded border px-3 py-2"
                        >
                            <option value="">Pilih</option>
                            {religions.map((r) => (
                                <option key={r}>{r}</option>
                            ))}
                        </select>
                    </label>
                    {field('parent_name', 'Nama orang tua/wali')}
                    {field('previous_school', 'Asal sekolah')}
                    {field('phone', 'Nomor telepon', 'tel')}
                    <label className="block">
                        <span className="text-sm font-medium">
                            Program keahlian
                        </span>
                        <select
                            required
                            value={data.intended_program}
                            onChange={(e) =>
                                setData('intended_program', e.target.value)
                            }
                            className="mt-1 w-full rounded border px-3 py-2"
                        >
                            <option value="">Pilih program</option>
                            {programs.map((program) => (
                                <option key={program}>{program}</option>
                            ))}
                        </select>
                        {errors.intended_program && (
                            <span className="text-sm text-red-600">
                                {errors.intended_program}
                            </span>
                        )}
                    </label>
                    <label className="block sm:col-span-2">
                        <span className="text-sm font-medium">Alamat</span>
                        <textarea
                            required
                            value={data.address}
                            onChange={(e) => setData('address', e.target.value)}
                            className="mt-1 w-full rounded border px-3 py-2"
                        />
                        {errors.address && (
                            <span className="text-sm text-red-600">
                                {errors.address}
                            </span>
                        )}
                    </label>
                    <button
                        disabled={processing}
                        className="rounded bg-blue-700 px-5 py-3 font-semibold text-white disabled:opacity-50 sm:col-span-2"
                    >
                        {processing ? 'Mengirim…' : 'Kirim pendaftaran'}
                    </button>
                </form>
            </main>
        </>
    );
}
