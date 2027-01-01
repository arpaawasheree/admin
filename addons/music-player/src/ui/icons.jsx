import React from 'react';

const Svg = ({ children, size = 20, filled = false, ...props }) => (
    <svg
        viewBox="0 0 24 24"
        width={size}
        height={size}
        fill={filled ? 'currentColor' : 'none'}
        stroke="currentColor"
        strokeWidth="1.8"
        strokeLinecap="round"
        strokeLinejoin="round"
        aria-hidden="true"
        focusable="false"
        {...props}
    >
        {children}
    </svg>
);

export const PlayIcon = (props) => (
    <Svg filled {...props}><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z" /></Svg>
);
export const PauseIcon = (props) => (
    <Svg filled {...props}><rect x="6.5" y="5" width="4" height="14" rx="1.2" /><rect x="13.5" y="5" width="4" height="14" rx="1.2" /></Svg>
);
export const PrevIcon = (props) => (
    <Svg {...props}><path d="M6 5v14" /><path d="M18 6.5 9.5 12l8.5 5.5Z" fill="currentColor" /></Svg>
);
export const NextIcon = (props) => (
    <Svg {...props}><path d="M18 5v14" /><path d="M6 6.5 14.5 12 6 17.5Z" fill="currentColor" /></Svg>
);
export const HeartIcon = ({ filled, ...props }) => (
    <Svg filled={filled} {...props}><path d="M12 20.3s-7.5-4.35-7.5-9.8A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.9c0 5.45-7.5 9.8-7.5 9.8Z" /></Svg>
);
export const ShuffleIcon = (props) => (
    <Svg {...props}><path d="M3 7h3.2c4.5 0 5.3 10 9.8 10H21" /><path d="M3 17h3.2c1.2 0 2.1-.7 2.9-1.7M14 8.7c.8-1 1.7-1.7 2.9-1.7H21" /><path d="m18 4 3 3-3 3M18 14l3 3-3 3" /></Svg>
);
export const CloseIcon = (props) => (
    <Svg {...props}><path d="M6 6l12 12M18 6 6 18" /></Svg>
);
export const QueueIcon = (props) => (
    <Svg {...props}><path d="M4 6h11M4 12h11M4 18h7" /><path d="M17 11v7.2" /><circle cx="17" cy="19" r="2" /><path d="M17 11l4-1v3" /></Svg>
);
export const LyricsIcon = (props) => (
    <Svg {...props}><path d="M5 5h14v11H9l-4 3Z" /><path d="M8.5 9h7M8.5 12.5h4.5" /></Svg>
);
export const VolumeIcon = ({ muted, ...props }) => (
    <Svg {...props}>
        <path d="M4 9.5h3L11 6v12l-4-3.5H4Z" />
        {muted ? <path d="m15 9 5 6M20 9l-5 6" /> : <><path d="M14.5 9.2a4 4 0 0 1 0 5.6" /><path d="M17.2 6.8a7.5 7.5 0 0 1 0 10.4" /></>}
    </Svg>
);
export const GripIcon = (props) => (
    <Svg {...props}><path d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01" strokeWidth="2.6" /></Svg>
);
export const MusicIcon = (props) => (
    <Svg {...props}><path d="M9 18V6l10-2v12" /><circle cx="6.5" cy="18" r="2.5" /><circle cx="16.5" cy="16" r="2.5" /></Svg>
);
export const MinimizeIcon = (props) => (
    <Svg {...props}><path d="M6 12h12" /></Svg>
);
export const ChevronUpIcon = (props) => (
    <Svg {...props}><path d="m6 15 6-6 6 6" /></Svg>
);
export const ChevronDownIcon = (props) => (
    <Svg {...props}><path d="m6 9 6 6 6-6" /></Svg>
);
export const EqualizerIcon = (props) => (
    <Svg {...props}>
        <path d="M5 4v6M5 14v6M12 4v3M12 11v9M19 4v9M19 17v3" />
        <circle cx="5" cy="12" r="2" />
        <circle cx="12" cy="9" r="2" />
        <circle cx="19" cy="15" r="2" />
    </Svg>
);
export const WaveformIcon = (props) => (
    <Svg {...props}>
        <path d="M4 12h1M7 8v8M10 5v14M13 9v6M16 6v12M19 10v4" strokeWidth="2" />
    </Svg>
);
