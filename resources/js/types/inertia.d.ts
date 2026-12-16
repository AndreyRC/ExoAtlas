// Types for the props Laravel shares with every Inertia page
// (see App\Http\Middleware\HandleInertiaRequests::share()).

export {};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
        };
    }
}
