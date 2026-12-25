import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  turbopack: {
    root: __dirname,
  },
  allowedDevOrigins: ["192.168.1.6", "https://192.168.1.6"],
  async rewrites() {
    const backendUrl = process.env.BACKEND_URL || 'http://127.0.0.1:8001';
    return [
      {
        source: '/api/:path*',
        destination: `${backendUrl}/api/:path*` 
      },
      {
        source: '/socket.io/:path*',
        destination: `${backendUrl}/socket.io/:path*` 
      }
    ];
  }
};

export default nextConfig;
