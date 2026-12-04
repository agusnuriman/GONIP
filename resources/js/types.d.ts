import "@inertiajs/core";

/**
 * Tipe props yang dibagikan HandleInertiaRequests. Inertia v3 membaca ini lewat
 * declaration merging (lihat node_modules/@inertiajs/core/types/types.d.ts),
 * sehingga usePage().props.auth bertipe, bukan unknown.
 *
 * Hanya `auth` yang dideklarasikan di sini. `flash` sengaja dibiarkan mengikuti
 * pola lama di halaman admin (dibaca lewat cast) sampai props itu dirapikan
 * sekaligus; mendeklarasikannya setengah-setengah justru menyembunyikan bentuk
 * aslinya.
 */

export type AuthUser = {
    id: number;
    name: string;
    email: string;
    role: string;
};

declare module "@inertiajs/core" {
    export interface InertiaConfig {
        sharedPageProps: {
            auth: { user: AuthUser | null };
        };
    }
}
