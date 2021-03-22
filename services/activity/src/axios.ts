import axios, {AxiosInstance, AxiosResponse} from 'axios';
import * as https from 'https';

// todo: Настроить сертификаты
const httpsAgent = new https.Agent({ rejectUnauthorized: false });
const config = {
  baseURL: process.env.ENDPOINT_API,
  timeout: 30000,
  httpsAgent,
  validateStatus (status: number) {
    return status < 500 // Resolve only if the status code is less than 500
  }
}
/* eslint-enable */

export const $axios: AxiosInstance = axios.create(config)
