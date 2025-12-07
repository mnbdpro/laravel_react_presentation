import {
    Award,
    BookOpen,
    Clock,
    FileCheck,
    TrendingUp,
    Users,
} from 'lucide-react';

const features = [
    {
        name: 'Comprehensive Courses',
        description:
            'Access a wide range of healthcare courses designed by industry experts, covering the latest medical practices and technologies.',
        icon: BookOpen,
    },
    {
        name: 'Interactive Quizzes',
        description:
            'Test your knowledge with interactive quizzes and assessments to ensure you master each topic before moving forward.',
        icon: FileCheck,
    },
    {
        name: 'Flexible Learning',
        description:
            'Learn at your own pace with 24/7 access to course materials. Study when and where it works best for you.',
        icon: Clock,
    },
    {
        name: 'Certified Programs',
        description:
            'Earn recognized certifications upon course completion to advance your professional career in healthcare.',
        icon: Award,
    },
    {
        name: 'Expert Instructors',
        description:
            'Learn from experienced healthcare professionals and educators who are leaders in their respective fields.',
        icon: Users,
    },
    {
        name: 'Track Progress',
        description:
            'Monitor your learning journey with detailed analytics and progress tracking to stay motivated and on track.',
        icon: TrendingUp,
    },
];

export function Features() {
    return (
        <div className="bg-white py-24 dark:bg-[#161615]">
            <div className="mx-auto max-w-7xl px-6 lg:px-8">
                <div className="mx-auto max-w-2xl text-center">
                    <h2 className="text-base font-semibold leading-7 text-[#f53003] dark:text-[#FF4433]">
                        Everything you need
                    </h2>
                    <p className="mt-2 text-3xl font-bold tracking-tight text-[#1b1b18] sm:text-4xl dark:text-[#EDEDEC]">
                        Professional Healthcare Education
                    </p>
                    <p className="mt-6 text-lg leading-8 text-[#706f6c] dark:text-[#A1A09A]">
                        Our platform provides all the tools and resources you need
                        to succeed in your healthcare education journey.
                    </p>
                </div>

                <div className="mx-auto mt-16 max-w-7xl sm:mt-20 lg:mt-24">
                    <div className="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3">
                        {features.map((feature) => {
                            const Icon = feature.icon;
                            return (
                                <div
                                    key={feature.name}
                                    className="group relative rounded-2xl border border-[#19140035] bg-[#FDFDFC] p-8 transition-all hover:border-[#f53003]/20 hover:shadow-lg dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:hover:border-[#FF4433]/20"
                                >
                                    <div className="mb-4 flex h-12 w-12 items-center justify-center rounded-lg bg-[#f53003]/10 transition-colors group-hover:bg-[#f53003]/20 dark:bg-[#FF4433]/10 dark:group-hover:bg-[#FF4433]/20">
                                        <Icon className="h-6 w-6 text-[#f53003] dark:text-[#FF4433]" />
                                    </div>
                                    <h3 className="mb-2 text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">
                                        {feature.name}
                                    </h3>
                                    <p className="text-sm leading-6 text-[#706f6c] dark:text-[#A1A09A]">
                                        {feature.description}
                                    </p>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </div>
    );
}
