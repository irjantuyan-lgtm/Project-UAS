<?php

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\TbUser;
use Illuminate\Support\Facades\Hash;

it('redirects guests from admin resources to the login page', function () {
    $this->get(route('login'))->assertOk();

    $this->get(route('user.index'))
        ->assertRedirect(route('login'));
});

it('does not allow non-admin users to log in', function () {
    TbUser::query()->create([
        'nama' => 'Nasabah',
        'email' => 'nasabah@example.test',
        'password' => 'nasabah-password',
        'role' => 'nasabah',
    ]);

    $this->from(route('login'))
        ->post(route('login'), [
            'email' => 'nasabah@example.test',
            'password' => 'nasabah-password',
        ])
        ->assertSessionHasErrors('email');
});

it('allows an admin to log in and view user records', function () {
    TbUser::query()->create([
        'nama' => 'Admin',
        'email' => 'admin@example.test',
        'password' => 'admin-password',
        'role' => 'admin',
    ]);
    TbUser::query()->create([
        'nama' => 'Nasabah',
        'email' => 'nasabah@example.test',
        'role' => 'nasabah',
    ]);

    $this->post(route('login'), [
        'email' => 'admin@example.test',
        'password' => 'admin-password',
    ])->assertRedirect(route('user.index'));

    $this->get(route('user.index'))
        ->assertOk()
        ->assertSee('nasabah@example.test');

    $this->get(route('user.create'))->assertOk();
});

it('keeps a user password when the edit form leaves it blank', function () {
    TbUser::query()->create([
        'nama' => 'Admin',
        'email' => 'admin@example.test',
        'password' => 'admin-password',
        'role' => 'admin',
    ]);
    $user = TbUser::query()->create([
        'nama' => 'Nasabah',
        'email' => 'nasabah@example.test',
        'password' => 'nasabah-password',
        'role' => 'nasabah',
    ]);

    $this->post(route('login'), [
        'email' => 'admin@example.test',
        'password' => 'admin-password',
    ]);

    $this->put(route('user.update', $user), [
        'nama' => 'Nasabah Baru',
        'email' => 'nasabah@example.test',
        'password' => '',
        'no_hp' => '',
        'alamat' => '',
        'role' => 'nasabah',
    ])->assertRedirect(route('user.index'));

    expect(Hash::check('nasabah-password', $user->fresh()->password))->toBeTrue();
});

it('creates products and prevents deleting a category that is still in use', function () {
    TbUser::query()->create([
        'nama' => 'Admin',
        'email' => 'admin@example.test',
        'password' => 'admin-password',
        'role' => 'admin',
    ]);

    $this->post(route('login'), [
        'email' => 'admin@example.test',
        'password' => 'admin-password',
    ]);

    $this->post(route('kategori.store'), [
        'nama_kategori' => 'Plastik',
        'deskripsi' => 'Sampah plastik',
    ])->assertRedirect(route('kategori.index'));

    $kategori = Kategori::query()->where('nama_kategori', 'Plastik')->firstOrFail();
    $this->get(route('kategori.index'))->assertOk();
    $this->get(route('kategori.create'))->assertOk();
    $this->get(route('produk.create'))->assertOk();

    $this->post(route('produk.store'), [
        'kategori_id' => $kategori->getKey(),
        'nama_produk' => 'Botol PET',
        'harga_per_kg' => 5000,
        'stok_kg' => 2.5,
    ])->assertRedirect(route('produk.index'));

    $produk = Produk::query()->where('nama_produk', 'Botol PET')->firstOrFail();

    $this->get(route('produk.index'))
        ->assertOk()
        ->assertSee('Botol PET')
        ->assertSee('Plastik');

    $this->delete(route('kategori.destroy', $kategori))
        ->assertSessionHas('error', 'Jenis sampah tidak dapat dihapus karena masih digunakan oleh produk.');

    $this->assertModelExists($kategori);
    $this->assertModelExists($produk);
});
