<?php

use App\Models\PklApplication;
use App\Models\PklMemorandum;
use App\Models\PklPartner;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->withoutVite());

it('shows the public PKL portal without exposing student records', function () {
    $partner = PklPartner::factory()->create();
    PklMemorandum::factory()->create([
        'pkl_partner_id' => $partner->id,
        'is_public' => true,
    ]);

    $this->get(route('pkl.entry'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('pkl/index')
            ->where('statistics.partners', 1)
            ->where('statistics.agreements', 1)
            ->where('auth.user', null)
            ->etc());
});

it('renders the public application form with eligible partner choices', function () {
    $partner = PklPartner::factory()->create(['name' => 'Mitra Terdaftar']);
    PklMemorandum::factory()->create(['pkl_partner_id' => $partner->id]);
    PklPartner::factory()->create(['name' => 'Belum Memiliki MOU']);

    $this->get(route('pkl.applications.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('pkl/applications/create')
            ->has('partners', 1)
            ->where('partners.0.name', 'Mitra Terdaftar')
            ->where('flash.success', null));
});

it('accepts a public application for an existing partner', function () {
    $partner = PklPartner::factory()->create();
    PklMemorandum::factory()->create(['pkl_partner_id' => $partner->id]);

    $this->post(route('pkl.applications.store'), [
        'applicant_name' => 'Calon Peserta',
        'email' => 'calon@example.test',
        'phone' => '081234567890',
        'class_name' => 'XI RPL 1',
        'partner_option' => 'existing',
        'pkl_partner_id' => $partner->id,
        'note' => 'Berminat di bidang teknologi.',
    ])->assertRedirect(route('pkl.applications.create'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pkl_applications', [
        'applicant_name' => 'Calon Peserta',
        'email' => 'calon@example.test',
        'pkl_partner_id' => $partner->id,
        'status' => 'pending',
        'proposed_partner_name' => null,
    ]);
});

it('accepts an application proposing a new partner without publishing it automatically', function () {
    $this->post(route('pkl.applications.store'), [
        'applicant_name' => 'Calon Peserta',
        'email' => 'calon@example.test',
        'partner_option' => 'new',
        'proposed_partner_name' => 'Perusahaan Usulan',
        'proposed_partner_business_field' => 'Teknologi',
        'proposed_partner_address' => 'Jalan Industri 1',
    ])->assertRedirect(route('pkl.applications.create'));

    $application = PklApplication::query()->firstOrFail();
    expect($application->pkl_partner_id)->toBeNull()
        ->and($application->proposed_partner_name)->toBe('Perusahaan Usulan')
        ->and(PklPartner::query()->count())->toBe(0);
});

it('validates applicant and selected partner details', function () {
    $partner = PklPartner::factory()->create();

    $this->from(route('pkl.applications.create'))
        ->post(route('pkl.applications.store'), [
            'applicant_name' => '',
            'email' => 'not-an-email',
            'partner_option' => 'existing',
            'pkl_partner_id' => $partner->id,
        ])
        ->assertRedirect(route('pkl.applications.create'))
        ->assertSessionHasErrors(['applicant_name', 'email']);

    expect(PklApplication::query()->count())->toBe(0);
});

it('rejects an existing partner that has no MOU record', function () {
    $partner = PklPartner::factory()->create();

    $this->post(route('pkl.applications.store'), [
        'applicant_name' => 'Calon Peserta',
        'email' => 'calon@example.test',
        'partner_option' => 'existing',
        'pkl_partner_id' => $partner->id,
    ])->assertSessionHasErrors('pkl_partner_id');

    expect(PklApplication::query()->count())->toBe(0);
});

it('filters and lists partner agreements while hiding private file paths', function () {
    Storage::fake('local');
    Storage::disk('local')->put('mou/public.pdf', 'public agreement');
    Storage::disk('local')->put('mou/private.pdf', 'private agreement');
    $partner = PklPartner::factory()->create([
        'name' => 'Mitra Teknologi',
        'business_field' => 'Pengembangan perangkat lunak',
    ]);
    $publicMemorandum = PklMemorandum::factory()->create([
        'pkl_partner_id' => $partner->id,
        'title' => 'Perjanjian Aktif',
        'file_path' => 'mou/public.pdf',
        'original_file_name' => 'perjanjian-publik.pdf',
        'is_public' => true,
        'ends_on' => now()->addMonth()->toDateString(),
    ]);
    PklMemorandum::factory()->create([
        'pkl_partner_id' => $partner->id,
        'title' => 'Perjanjian Rahasia',
        'file_path' => 'mou/private.pdf',
        'is_public' => false,
    ]);

    $this->get(route('pkl.partners.index', ['q' => 'Teknologi', 'status' => 'aktif']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('pkl/partners/index')
            ->where('partners.total', 1)
            ->where('partners.data.0.name', 'Mitra Teknologi')
            ->has('partners.data.0.memoranda', 2)
            ->where('partners.data.0.memoranda.0.is_public', false)
            ->where('partners.data.0.memoranda.0.file_url', null)
            ->where('partners.data.0.memoranda.1.id', $publicMemorandum->id)
            ->where('partners.data.0.memoranda.1.file_url', route('pkl.memoranda.file', $publicMemorandum))
            ->missing('partners.data.0.memoranda.0.file_path')
            ->missing('partners.data.0.memoranda.1.file_path')
            ->where('filters.q', 'Teknologi'));
});

it('serves only public MOU files', function () {
    Storage::fake('local');
    Storage::disk('local')->put('mou/public.pdf', 'public agreement');
    Storage::disk('local')->put('mou/private.pdf', 'private agreement');
    $partner = PklPartner::factory()->create();
    $publicMemorandum = PklMemorandum::factory()->create([
        'pkl_partner_id' => $partner->id,
        'file_path' => 'mou/public.pdf',
        'original_file_name' => 'public.pdf',
        'is_public' => true,
    ]);
    $privateMemorandum = PklMemorandum::factory()->create([
        'pkl_partner_id' => $partner->id,
        'file_path' => 'mou/private.pdf',
        'is_public' => false,
    ]);

    $this->get(route('pkl.memoranda.file', $publicMemorandum))
        ->assertDownload('public.pdf');
    $this->get(route('pkl.memoranda.file', $privateMemorandum))->assertNotFound();
});

it('rejects invalid partner filters', function () {
    $this->get(route('pkl.partners.index', ['status' => 'pending']))
        ->assertSessionHasErrors('status');
});
