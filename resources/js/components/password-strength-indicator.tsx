import { useEffect, useState } from 'react';

interface PasswordStrengthIndicatorProps {
    password: string;
}

interface StrengthLevel {
    label: string;
    color: string;
    score: number;
}

export function PasswordStrengthIndicator({
    password,
}: PasswordStrengthIndicatorProps) {
    const [strength, setStrength] = useState<StrengthLevel>({
        label: '',
        color: '',
        score: 0,
    });

    useEffect(() => {
        if (!password) {
            setStrength({ label: '', color: '', score: 0 });
            return;
        }

        let score = 0;

        if (password.length >= 8) score++;
        if (password.length >= 12) score++;
        if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
        if (/\d/.test(password)) score++;
        if (/[^a-zA-Z\d]/.test(password)) score++;

        let strengthLevel: StrengthLevel;

        if (score <= 1) {
            strengthLevel = {
                label: 'Weak',
                color: 'bg-red-500',
                score: 25,
            };
        } else if (score === 2) {
            strengthLevel = {
                label: 'Fair',
                color: 'bg-orange-500',
                score: 50,
            };
        } else if (score === 3) {
            strengthLevel = {
                label: 'Good',
                color: 'bg-yellow-500',
                score: 75,
            };
        } else {
            strengthLevel = {
                label: 'Strong',
                color: 'bg-green-500',
                score: 100,
            };
        }

        setStrength(strengthLevel);
    }, [password]);

    if (!password) return null;

    return (
        <div className="space-y-2">
            <div className="flex h-2 w-full overflow-hidden rounded-full bg-secondary">
                <div
                    className={`transition-all duration-300 ${strength.color}`}
                    style={{ width: `${strength.score}%` }}
                />
            </div>
            <div className="flex items-center justify-between text-xs">
                <span className="text-muted-foreground">
                    Password strength: <strong>{strength.label}</strong>
                </span>
                <span className="text-muted-foreground">
                    {strength.score}%
                </span>
            </div>
            {strength.score < 75 && (
                <ul className="list-disc space-y-1 pl-4 text-xs text-muted-foreground">
                    {password.length < 8 && (
                        <li>Use at least 8 characters</li>
                    )}
                    {!/[a-z]/.test(password) && (
                        <li>Include lowercase letters</li>
                    )}
                    {!/[A-Z]/.test(password) && (
                        <li>Include uppercase letters</li>
                    )}
                    {!/\d/.test(password) && <li>Include numbers</li>}
                    {!/[^a-zA-Z\d]/.test(password) && (
                        <li>Include special characters</li>
                    )}
                </ul>
            )}
        </div>
    );
}
