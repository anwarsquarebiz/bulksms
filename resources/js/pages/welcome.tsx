import { Head, Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { dashboard, login, register } from '@/routes';
import type { SharedData } from '@/types';

export default function Welcome({
    canRegister = true,
}: {
    canRegister?: boolean;
}) {
    const { auth, name } = usePage<SharedData>().props;

    return (
        <>
            <Head title="Welcome">
                <link rel="preconnect" href="https://fonts.bunny.net" />
                <link
                    href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800"
                    rel="stylesheet"
                />
            </Head>

            <div className="welcome min-h-dvh bg-white text-[#121C2D]">
                {/* Nav — Twilio-style white bar */}
                <header className="welcome-fade relative z-20 border-b border-[#121C2D]/[0.08] bg-white">
                    <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 sm:h-[4.5rem] sm:px-8">
                        <Link href="/" className="flex items-center gap-2.5">
                            <span className="flex size-8 items-center justify-center rounded-full bg-[#F22F46]">
                                <AppLogoIcon className="size-4 text-white" />
                            </span>
                            <span className="text-[1.15rem] font-bold tracking-tight text-[#F22F46]">
                                {name}
                            </span>
                        </Link>

                        <nav className="flex items-center gap-2 sm:gap-3">
                            {auth.user ? (
                                <Link
                                    href={dashboard()}
                                    className="rounded-lg bg-[#0263E0] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0052b8]"
                                >
                                    Dashboard
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={login()}
                                        className="px-3 py-2 text-sm font-semibold text-[#121C2D]/80 transition hover:text-[#121C2D]"
                                    >
                                        Log in
                                    </Link>
                                    {canRegister && (
                                        <Link
                                            href={register()}
                                            className="rounded-lg bg-[#0263E0] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0052b8]"
                                        >
                                            Start for free
                                        </Link>
                                    )}
                                </>
                            )}
                        </nav>
                    </div>
                </header>

                {/* Hero — dark full-bleed */}
                <section className="relative overflow-hidden bg-[#121C2D]">
                    <div
                        aria-hidden
                        className="pointer-events-none absolute inset-0 opacity-[0.18]"
                        style={{
                            backgroundImage:
                                'radial-gradient(circle at 1px 1px, #ffffff 1px, transparent 0)',
                            backgroundSize: '28px 28px',
                            maskImage:
                                'radial-gradient(ellipse 70% 80% at 75% 50%, black, transparent)',
                        }}
                    />

                    <div className="relative mx-auto grid max-w-6xl gap-12 px-5 py-16 sm:px-8 sm:py-20 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:gap-10 lg:py-24">
                        <div className="welcome-fade welcome-delay-1 max-w-xl">
                            <p className="mb-4 text-3xl font-extrabold tracking-tight text-[#F22F46] sm:text-4xl">
                                {name}
                            </p>
                            <h1 className="mb-6 text-[2rem] font-extrabold leading-[1.12] tracking-tight text-white sm:text-[2.5rem] lg:text-[2.85rem]">
                                The platform for SMS that actually delivers.
                            </h1>
                            <p className="mb-9 max-w-lg text-base leading-relaxed text-white/70 sm:text-lg">
                                Send single messages or full campaigns, manage
                                contacts, and track delivery — all from one
                                reliable workspace.
                            </p>

                            <div className="flex flex-wrap items-center gap-4">
                                {auth.user ? (
                                    <Link
                                        href={dashboard()}
                                        className="rounded-lg bg-[#0263E0] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#0052b8]"
                                    >
                                        Open dashboard
                                    </Link>
                                ) : (
                                    <>
                                        {canRegister && (
                                            <Link
                                                href={register()}
                                                className="rounded-lg bg-[#0263E0] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#0052b8]"
                                            >
                                                Start for free
                                            </Link>
                                        )}
                                        <Link
                                            href={login()}
                                            className="group inline-flex items-center gap-1.5 text-sm font-semibold text-white transition hover:text-white/80"
                                        >
                                            Sign in
                                            <span
                                                aria-hidden
                                                className="transition group-hover:translate-x-0.5"
                                            >
                                                →
                                            </span>
                                        </Link>
                                    </>
                                )}
                            </div>
                        </div>

                        {/* Dominant visual — edge plane, not a card */}
                        <div
                            aria-hidden
                            className="welcome-fade welcome-delay-2 relative mx-auto w-full max-w-md lg:max-w-none"
                        >
                            <svg
                                viewBox="0 0 440 420"
                                fill="none"
                                xmlns="http://www.w3.org/2000/svg"
                                className="h-auto w-full"
                            >
                                <circle
                                    cx="220"
                                    cy="210"
                                    r="150"
                                    stroke="white"
                                    strokeOpacity="0.08"
                                    strokeWidth="1.5"
                                />
                                <circle
                                    cx="220"
                                    cy="210"
                                    r="100"
                                    stroke="white"
                                    strokeOpacity="0.1"
                                    strokeWidth="1.5"
                                />
                                <circle
                                    className="welcome-ring"
                                    cx="220"
                                    cy="210"
                                    r="55"
                                    stroke="#F22F46"
                                    strokeOpacity="0.55"
                                    strokeWidth="2"
                                />

                                {/* Outbound message */}
                                <g className="welcome-msg welcome-msg-1">
                                    <rect
                                        x="70"
                                        y="88"
                                        width="180"
                                        height="72"
                                        rx="14"
                                        fill="#F22F46"
                                    />
                                    <rect
                                        x="90"
                                        y="110"
                                        width="110"
                                        height="8"
                                        rx="4"
                                        fill="white"
                                        fillOpacity="0.95"
                                    />
                                    <rect
                                        x="90"
                                        y="128"
                                        width="74"
                                        height="8"
                                        rx="4"
                                        fill="white"
                                        fillOpacity="0.45"
                                    />
                                </g>

                                {/* Inbound message */}
                                <g className="welcome-msg welcome-msg-2">
                                    <rect
                                        x="190"
                                        y="188"
                                        width="170"
                                        height="64"
                                        rx="14"
                                        fill="white"
                                        fillOpacity="0.12"
                                    />
                                    <rect
                                        x="210"
                                        y="208"
                                        width="100"
                                        height="8"
                                        rx="4"
                                        fill="white"
                                        fillOpacity="0.55"
                                    />
                                    <rect
                                        x="210"
                                        y="226"
                                        width="60"
                                        height="8"
                                        rx="4"
                                        fill="white"
                                        fillOpacity="0.28"
                                    />
                                </g>

                                {/* Campaign burst */}
                                <g className="welcome-msg welcome-msg-3">
                                    <rect
                                        x="95"
                                        y="286"
                                        width="200"
                                        height="72"
                                        rx="14"
                                        fill="#0263E0"
                                    />
                                    <rect
                                        x="115"
                                        y="308"
                                        width="130"
                                        height="8"
                                        rx="4"
                                        fill="white"
                                        fillOpacity="0.95"
                                    />
                                    <rect
                                        x="115"
                                        y="326"
                                        width="88"
                                        height="8"
                                        rx="4"
                                        fill="white"
                                        fillOpacity="0.4"
                                    />
                                </g>

                                <circle cx="220" cy="210" r="10" fill="#F22F46" />
                                <circle
                                    cx="120"
                                    cy="160"
                                    r="5"
                                    fill="white"
                                    fillOpacity="0.5"
                                />
                                <circle
                                    cx="330"
                                    cy="250"
                                    r="5"
                                    fill="white"
                                    fillOpacity="0.5"
                                />
                                <circle
                                    cx="280"
                                    cy="120"
                                    r="4"
                                    fill="#0263E0"
                                />
                            </svg>
                        </div>
                    </div>
                </section>

                {/* Capabilities — one job */}
                <section className="border-b border-[#121C2D]/[0.08] bg-white">
                    <div className="mx-auto max-w-6xl px-5 py-16 sm:px-8 sm:py-20">
                        <h2 className="mb-3 max-w-xl text-3xl font-extrabold tracking-tight text-[#121C2D] sm:text-4xl">
                            Building blocks for every message.
                        </h2>
                        <p className="mb-12 max-w-xl text-base leading-relaxed text-[#121C2D]/65 sm:text-lg">
                            Everything you need to reach customers by SMS —
                            without stitching together five different tools.
                        </p>

                        <div className="grid gap-10 sm:grid-cols-3 sm:gap-8">
                            {[
                                {
                                    title: 'Messaging',
                                    body: 'Send single or bulk SMS with clear delivery status and error tracking.',
                                },
                                {
                                    title: 'Campaigns',
                                    body: 'Launch scheduled campaigns to contact groups and watch progress in real time.',
                                },
                                {
                                    title: 'Inbox',
                                    body: 'See replies in one place so conversations don’t get lost after the send.',
                                },
                            ].map((item) => (
                                <div key={item.title}>
                                    <div className="mb-4 h-1 w-10 bg-[#F22F46]" />
                                    <h3 className="mb-2 text-lg font-bold text-[#121C2D]">
                                        {item.title}
                                    </h3>
                                    <p className="text-sm leading-relaxed text-[#121C2D]/65 sm:text-[0.95rem]">
                                        {item.body}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                {/* Closing CTA */}
                <section className="bg-[#121C2D]">
                    <div className="mx-auto flex max-w-6xl flex-col items-start justify-between gap-8 px-5 py-14 sm:px-8 sm:py-16 md:flex-row md:items-center">
                        <div className="max-w-lg">
                            <h2 className="mb-3 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                                Ready to send your next campaign?
                            </h2>
                            <p className="text-sm leading-relaxed text-white/65 sm:text-base">
                                Get into the console and start messaging in
                                minutes.
                            </p>
                        </div>
                        {auth.user ? (
                            <Link
                                href={dashboard()}
                                className="shrink-0 rounded-lg bg-[#0263E0] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#0052b8]"
                            >
                                Go to dashboard
                            </Link>
                        ) : (
                            <Link
                                href={canRegister ? register() : login()}
                                className="shrink-0 rounded-lg bg-[#0263E0] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#0052b8]"
                            >
                                {canRegister ? 'Start for free' : 'Sign in'}
                            </Link>
                        )}
                    </div>
                </section>

                <footer className="border-t border-[#121C2D]/[0.08] bg-white">
                    <div className="mx-auto flex max-w-6xl items-center justify-between px-5 py-6 sm:px-8">
                        <span className="text-sm font-semibold text-[#F22F46]">
                            {name}
                        </span>
                        <span className="text-xs text-[#121C2D]/45">
                            © {new Date().getFullYear()}
                        </span>
                    </div>
                </footer>
            </div>

            <style>{`
                .welcome {
                    font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
                }
                .welcome-fade {
                    animation: welcomeIn 0.7s ease-out both;
                }
                .welcome-delay-1 { animation-delay: 0.08s; }
                .welcome-delay-2 { animation-delay: 0.18s; }
                .welcome-msg {
                    animation: welcomeMsg 0.65s ease-out both;
                }
                .welcome-msg-1 { animation-delay: 0.35s; }
                .welcome-msg-2 { animation-delay: 0.5s; }
                .welcome-msg-3 { animation-delay: 0.65s; }
                .welcome-ring {
                    animation: welcomeRing 3.5s ease-in-out infinite;
                    transform-origin: center;
                    transform-box: fill-box;
                }
                @keyframes welcomeIn {
                    from { opacity: 0; transform: translateY(12px); }
                    to { opacity: 1; transform: translateY(0); }
                }
                @keyframes welcomeMsg {
                    from { opacity: 0; transform: translateY(10px); }
                    to { opacity: 1; transform: translateY(0); }
                }
                @keyframes welcomeRing {
                    0%, 100% { opacity: 0.45; transform: scale(1); }
                    50% { opacity: 0.85; transform: scale(1.06); }
                }
            `}</style>
        </>
    );
}
