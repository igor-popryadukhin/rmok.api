require('dotenv').config({
    path: '.env',
    encoding: 'utf-8'
});

export const usersList = new Map<string, Record<string, any>>();

import './app'
import './rest'
// import './ami'

