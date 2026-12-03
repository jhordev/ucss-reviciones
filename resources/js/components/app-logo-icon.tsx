import type { ImgHTMLAttributes } from 'react';

export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            {...props}
            src={`${import.meta.env.VITE_BASE_PATH ?? ''}/icono_logo.png`}
            alt="Logo"
            className={`object-contain ${className ?? ''}`}
        />
    );
}
