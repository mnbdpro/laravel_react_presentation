import { Link } from '@inertiajs/react';
import { Facebook, Linkedin, Twitter } from 'lucide-react';

export function Footer() {
    const currentYear = new Date().getFullYear();

    return (
        <footer className="w-full border-t border-[#19140035] bg-white dark:border-[#3E3E3A] dark:bg-[#161615]">
            <div className="mx-auto max-w-7xl px-6 py-12 lg:px-8">
                <div className="grid grid-cols-1 gap-8 md:grid-cols-4">
                    <div className="col-span-1 md:col-span-2">
                        <h3 className="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">
                            LMS Santé Pro
                        </h3>
                        <p className="mt-2 max-w-md text-sm text-[#706f6c] dark:text-[#A1A09A]">
                            A professional learning management system for healthcare education.
                            Empowering healthcare professionals with quality online training.
                        </p>
                        <div className="mt-4 flex space-x-4">
                            <a
                                href="#"
                                className="text-[#706f6c] transition-colors hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                aria-label="Facebook"
                            >
                                <Facebook className="h-5 w-5" />
                            </a>
                            <a
                                href="#"
                                className="text-[#706f6c] transition-colors hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                aria-label="Twitter"
                            >
                                <Twitter className="h-5 w-5" />
                            </a>
                            <a
                                href="#"
                                className="text-[#706f6c] transition-colors hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                aria-label="LinkedIn"
                            >
                                <Linkedin className="h-5 w-5" />
                            </a>
                        </div>
                    </div>

                    <div>
                        <h4 className="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">
                            Platform
                        </h4>
                        <ul className="mt-4 space-y-2">
                            <li>
                                <Link
                                    href="/formations"
                                    className="text-sm text-[#706f6c] transition-colors hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                >
                                    Formations
                                </Link>
                            </li>
                            <li>
                                <Link
                                    href="/about"
                                    className="text-sm text-[#706f6c] transition-colors hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                >
                                    About Us
                                </Link>
                            </li>
                            <li>
                                <Link
                                    href="/contact"
                                    className="text-sm text-[#706f6c] transition-colors hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                >
                                    Contact
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h4 className="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">
                            Legal
                        </h4>
                        <ul className="mt-4 space-y-2">
                            <li>
                                <Link
                                    href="/privacy"
                                    className="text-sm text-[#706f6c] transition-colors hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                >
                                    Privacy Policy
                                </Link>
                            </li>
                            <li>
                                <Link
                                    href="/terms"
                                    className="text-sm text-[#706f6c] transition-colors hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                >
                                    Terms of Service
                                </Link>
                            </li>
                            <li>
                                <Link
                                    href="/cookies"
                                    className="text-sm text-[#706f6c] transition-colors hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                >
                                    Cookie Policy
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>

                <div className="mt-8 border-t border-[#19140035] pt-8 dark:border-[#3E3E3A]">
                    <p className="text-center text-sm text-[#706f6c] dark:text-[#A1A09A]">
                        &copy; {currentYear} LMS Santé Pro. All rights reserved.
                    </p>
                </div>
            </div>
        </footer>
    );
}
