'use client';

import { createContext, useContext } from 'react';

export const UserContext = createContext<{ user: any; reload: () => void }>(null!);
export const useUser = () => useContext(UserContext);
