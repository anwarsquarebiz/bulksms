import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" fill="currentColor">
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M10 2C7.79086 2 6 3.79086 6 6V24C6 26.2091 7.79086 28 10 28H7V33C7 33.5304 7.21071 34.0391 7.58579 34.4142C8.36684 35.1953 9.63316 35.1953 10.4142 34.4142L16.8284 28H30C32.2091 28 34 26.2091 34 24V6C34 3.79086 32.2091 2 30 2H10ZM13 10C12.4477 10 12 10.4477 12 11C12 11.5523 12.4477 12 13 12H27C27.5523 12 28 11.5523 28 11C28 10.4477 27.5523 10 27 10H13ZM12 17C12 16.4477 12.4477 16 13 16H22C22.5523 16 23 16.4477 23 17C23 17.5523 22.5523 18 22 18H13C12.4477 18 12 17.5523 12 17Z"
            />
        </svg>
    );
}
