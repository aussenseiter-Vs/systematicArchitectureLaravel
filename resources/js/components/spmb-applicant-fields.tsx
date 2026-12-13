type ApplicantData = {
    applicant_name: string;
    gender: 'L' | 'P';
    religion: string;
    address: string;
    parent_name: string;
    previous_school: string;
    phone: string;
    intended_program: string;
};

const input =
    'rounded-lg border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-slate-950';

export default function SpmbApplicantFields({
    applicant,
    errors,
}: {
    applicant?: Partial<ApplicantData>;
    errors: Record<string, string>;
}) {
    const religions = [
        'Islam',
        'Kristen',
        'Katolik',
        'Hindu',
        'Buddha',
        'Konghucu',
    ];
    const programs = [
        'Perhotelan',
        'Pengembangan Perangkat Lunak Dan Gim',
        'Akuntansi',
    ];

    return (
        <>
            <label className="grid gap-1 text-sm">
                Nama lengkap
                <input
                    className={input}
                    defaultValue={applicant?.applicant_name}
                    maxLength={255}
                    name="applicant_name"
                    required
                />
                {errors.applicant_name && (
                    <span className="text-red-700">
                        {errors.applicant_name}
                    </span>
                )}
            </label>
            <label className="grid gap-1 text-sm">
                Jenis kelamin
                <select
                    className={input}
                    defaultValue={applicant?.gender ?? 'L'}
                    name="gender"
                    required
                >
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
                {errors.gender && (
                    <span className="text-red-700">{errors.gender}</span>
                )}
            </label>
            <label className="grid gap-1 text-sm">
                Agama
                <select
                    className={input}
                    defaultValue={applicant?.religion ?? ''}
                    name="religion"
                    required
                >
                    <option value="">Pilih agama</option>
                    {religions.map((religion) => (
                        <option key={religion}>{religion}</option>
                    ))}
                </select>
                {errors.religion && (
                    <span className="text-red-700">{errors.religion}</span>
                )}
            </label>
            <label className="grid gap-1 text-sm">
                Program pilihan
                <input
                    className={input}
                    defaultValue={applicant?.intended_program}
                    list="spmb-program-options"
                    maxLength={150}
                    name="intended_program"
                    required
                />
                <datalist id="spmb-program-options">
                    {programs.map((program) => (
                        <option key={program} value={program} />
                    ))}
                </datalist>
                {errors.intended_program && (
                    <span className="text-red-700">
                        {errors.intended_program}
                    </span>
                )}
            </label>
            <label className="grid gap-1 text-sm">
                Nama orang tua/wali
                <input
                    className={input}
                    defaultValue={applicant?.parent_name}
                    maxLength={255}
                    name="parent_name"
                    required
                />
                {errors.parent_name && (
                    <span className="text-red-700">{errors.parent_name}</span>
                )}
            </label>
            <label className="grid gap-1 text-sm">
                Asal sekolah
                <input
                    className={input}
                    defaultValue={applicant?.previous_school}
                    maxLength={255}
                    name="previous_school"
                    required
                />
                {errors.previous_school && (
                    <span className="text-red-700">
                        {errors.previous_school}
                    </span>
                )}
            </label>
            <label className="grid gap-1 text-sm">
                Nomor HP
                <input
                    className={input}
                    defaultValue={applicant?.phone}
                    maxLength={20}
                    name="phone"
                    required
                />
                {errors.phone && (
                    <span className="text-red-700">{errors.phone}</span>
                )}
            </label>
            <label className="grid gap-1 text-sm sm:col-span-2">
                Alamat
                <textarea
                    className={input}
                    defaultValue={applicant?.address}
                    name="address"
                    required
                    rows={3}
                />
                {errors.address && (
                    <span className="text-red-700">{errors.address}</span>
                )}
            </label>
        </>
    );
}
