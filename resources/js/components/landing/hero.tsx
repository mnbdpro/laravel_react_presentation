import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, BookOpen } from 'lucide-react';

interface HeroProps {
    canRegister: boolean;
}

export function Hero({ canRegister }: HeroProps) {
    const { auth } = usePage<SharedData>().props;

    return (
        <div className="relative overflow-hidden bg-gradient-to-b from-white to-[#FDFDFC] py-20 dark:from-[#161615] dark:to-[#0a0a0a]">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                <div className="mx-auto max-w-3xl text-center">
                    <div className="mb-8 inline-flex items-center rounded-full border border-[#19140035] bg-white px-4 py-2 text-sm dark:border-[#3E3E3A] dark:bg-[#161615]">
                        <BookOpen className="mr-2 h-4 w-4 text-[#f53003] dark:text-[#FF4433]" />
                        <span className="text-[#706f6c] dark:text-[#A1A09A]">
                            Professional Healthcare Training Platform
                        </span>
                    </div>

                    <h1 className="mb-6 text-5xl font-bold tracking-tight text-[#1b1b18] sm:text-6xl lg:text-7xl dark:text-[#EDEDEC]">
                        Learn Healthcare,{' '}
                        <span className="text-[#f53003] dark:text-[#FF4433]">
                            At Your Pace
                        </span>
                    </h1>

                    <p className="mx-auto mb-10 max-w-2xl text-lg leading-8 text-[#706f6c] dark:text-[#A1A09A]">
                        Access professional healthcare courses, earn certifications,
                        and advance your career with our comprehensive learning
                        management system designed for healthcare professionals.
                    </p>

                    <div className="flex items-center justify-center gap-4">
                        {auth.user ? (
                            <Link href={dashboard()}>
                                <Button
                                    size="lg"
                                    className="group bg-[#f53003] text-white hover:bg-[#d42a02] dark:bg-[#FF4433] dark:hover:bg-[#e03322]"
                                >
                                    Go to Dashboard
                                    <ArrowRight className="ml-2 h-4 w-4 transition-transform group-hover:translate-x-1" />
                                </Button>
                            </Link>
                        ) : (
                            <>
                                {canRegister && (
                                    <Link href={register()}>
                                        <Button
                                            size="lg"
                                            className="group bg-[#f53003] text-white hover:bg-[#d42a02] dark:bg-[#FF4433] dark:hover:bg-[#e03322]"
                                        >
                                            Get Started Free
                                            <ArrowRight className="ml-2 h-4 w-4 transition-transform group-hover:translate-x-1" />
                                        </Button>
                                    </Link>
                                )}
                                <Link href={login()}>
                                    <Button
                                        size="lg"
                                        variant="outline"
                                        className="border-[#19140035] hover:border-[#1915014a] dark:border-[#3E3E3A] dark:hover:border-[#62605b]"
                                    >
                                        Sign In
                                    </Button>
                                </Link>
                            </>
                        )}
                    </div>
                </div>
            </div>

            <div className="absolute inset-0 -z-10 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px]" />
        </div>
    );
}
