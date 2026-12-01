
import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
    stages: [
        { duration: '30s', target: 10 },
        { duration: '30s', target: 25 },
        { duration: '30s', target: 50 },
        { duration: '30s', target: 50 },
        { duration: '30s', target: 0 },
    ],

    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<5000'],
        checks: ['rate>0.95'],
    },
};

export default function () {
    const response = http.get('http://127.0.0.1:8000/');

    check(response, {
        'Estado HTTP 200': (r) => r.status === 200,
        'Respuesta menor a 5 segundos': (r) => r.timings.duration < 5000,
    });

    sleep(1);
}





